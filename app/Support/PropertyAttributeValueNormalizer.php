<?php

namespace App\Support;

/** Shared strict conversion rules for imported EAV values. */
class PropertyAttributeValueNormalizer
{
    /**
     * @param  list<string>  $options  Active option values for select definitions.
     * @return array{valid: bool, value: mixed, reason: ?string}
     */
    public static function normalize(string $type, mixed $value, array $options = []): array
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return ['valid' => true, 'value' => null, 'reason' => null];
        }

        return match ($type) {
            'boolean' => self::boolean($value),
            'integer' => self::integer($value),
            'decimal' => self::decimal($value),
            'select' => self::select($value, $options),
            'text' => self::text($value),
            default => ['valid' => false, 'value' => null, 'reason' => 'Unsupported attribute type.'],
        };
    }

    /** @return array{valid: bool, value: bool|null, reason: ?string} */
    private static function boolean(mixed $value): array
    {
        if (is_bool($value)) {
            return ['valid' => true, 'value' => $value, 'reason' => null];
        }
        $normalized = is_string($value) ? mb_strtolower(trim($value)) : $value;
        if (in_array($normalized, [1, '1', 'true', 'yes', 'oui', 'vrai', 'o', 'x', 'نعم'], true)) {
            return ['valid' => true, 'value' => true, 'reason' => null];
        }
        if (in_array($normalized, [0, '0', 'false', 'no', 'non', 'faux', 'n', 'لا'], true)) {
            return ['valid' => true, 'value' => false, 'reason' => null];
        }

        return ['valid' => false, 'value' => null, 'reason' => 'Invalid Boolean value.'];
    }

    /** @return array{valid: bool, value: int|null, reason: ?string} */
    private static function integer(mixed $value): array
    {
        if (is_int($value)) {
            return ['valid' => true, 'value' => $value, 'reason' => null];
        }
        if (is_float($value)) {
            if (is_finite($value) && floor($value) === $value && $value >= PHP_INT_MIN && $value <= PHP_INT_MAX) {
                return ['valid' => true, 'value' => (int) $value, 'reason' => null];
            }

            return ['valid' => false, 'value' => null, 'reason' => 'Invalid or out of range integer value.'];
        }
        if (! is_string($value) || ! preg_match('/^[+-]?\d+$/', trim($value))) {
            return ['valid' => false, 'value' => null, 'reason' => 'Invalid integer value.'];
        }

        $normalized = trim($value);
        $negative = str_starts_with($normalized, '-');
        $digits = ltrim($normalized, '+-0');
        if ($digits === '') {
            return ['valid' => true, 'value' => 0, 'reason' => null];
        }
        $limit = $negative ? substr((string) PHP_INT_MIN, 1) : (string) PHP_INT_MAX;
        if (strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) > 0)) {
            return ['valid' => false, 'value' => null, 'reason' => 'Integer value exceeds storage range.'];
        }

        return ['valid' => true, 'value' => (int) $normalized, 'reason' => null];
    }

    /** @return array{valid: bool, value: string|null, reason: ?string} */
    private static function decimal(mixed $value): array
    {
        if (is_int($value)) {
            $normalized = (string) $value;
        } elseif (is_float($value)) {
            if (! is_finite($value)) {
                return ['valid' => false, 'value' => null, 'reason' => 'Invalid decimal value.'];
            }
            $normalized = sprintf('%.15g', $value);
        } elseif (is_string($value)) {
            $normalized = preg_replace('/[\s\p{Z}]+/u', '', trim($value)) ?? '';
        } else {
            return ['valid' => false, 'value' => null, 'reason' => 'Invalid decimal value.'];
        }

        $sign = '';
        if (str_starts_with($normalized, '-') || str_starts_with($normalized, '+')) {
            $sign = str_starts_with($normalized, '-') ? '-' : '';
            $normalized = substr($normalized, 1);
        }

        $comma = strrpos($normalized, ',');
        $dot = strrpos($normalized, '.');
        if ($comma !== false && $dot !== false) {
            $decimalSeparator = $comma > $dot ? ',' : '.';
            $thousandsSeparator = $decimalSeparator === ',' ? '.' : ',';
            $parts = explode($decimalSeparator, $normalized);
            if (count($parts) !== 2 || ! self::validGroupedInteger($parts[0], $thousandsSeparator)) {
                return ['valid' => false, 'value' => null, 'reason' => 'Ambiguous decimal separators.'];
            }
            $normalized = str_replace($thousandsSeparator, '', $parts[0]).'.'.$parts[1];
        } elseif ($comma !== false || $dot !== false) {
            $separator = $comma !== false ? ',' : '.';
            $parts = explode($separator, $normalized);
            if (count($parts) > 2) {
                if (! self::validGroupedInteger($normalized, $separator)) {
                    return ['valid' => false, 'value' => null, 'reason' => 'Ambiguous decimal separators.'];
                }
                $normalized = str_replace($separator, '', $normalized);
            } elseif (count($parts) === 2) {
                [$whole, $fraction] = $parts;
                if ($fraction === '' || ! ctype_digit($fraction)) {
                    return ['valid' => false, 'value' => null, 'reason' => 'Invalid decimal value.'];
                }
                if (strlen($fraction) === 3 && self::validGroupedInteger($normalized, $separator)) {
                    $normalized = str_replace($separator, '', $normalized);
                } else {
                    $normalized = $whole.'.'.$fraction;
                }
            }
        }

        if (! preg_match('/^(\d+)(?:\.(\d+))?$/', $normalized, $parts)) {
            return ['valid' => false, 'value' => null, 'reason' => 'Invalid decimal value.'];
        }
        $integerDigits = ltrim($parts[1], '0');
        $fractionDigits = rtrim($parts[2] ?? '', '0');
        if (strlen($integerDigits) > 12 || strlen($fractionDigits) > 6) {
            return ['valid' => false, 'value' => null, 'reason' => 'Decimal exceeds DECIMAL(18,6) precision.'];
        }

        return [
            'valid' => true,
            'value' => $sign.($integerDigits === '' ? '0' : $integerDigits).($fractionDigits === '' ? '' : '.'.$fractionDigits),
            'reason' => null,
        ];
    }

    private static function validGroupedInteger(string $value, string $separator): bool
    {
        return preg_match('/^\d{1,3}(?:'.preg_quote($separator, '/').'\d{3})+$/', $value) === 1;
    }

    /** @param list<string> $options
     * @return array{valid: bool, value: string|null, reason: ?string}
     */
    private static function select(mixed $value, array $options): array
    {
        $text = self::text($value);
        if (! $text['valid'] || $text['value'] === null || ! in_array($text['value'], $options, true)) {
            return ['valid' => false, 'value' => null, 'reason' => 'Select value is not an approved option.'];
        }

        return $text;
    }

    /** @return array{valid: bool, value: string|null, reason: ?string} */
    private static function text(mixed $value): array
    {
        if (! is_scalar($value)) {
            return ['valid' => false, 'value' => null, 'reason' => 'Text value must be scalar.'];
        }

        $normalized = is_bool($value)
            ? ($value ? 'true' : 'false')
            : trim((string) $value);

        return ['valid' => true, 'value' => $normalized, 'reason' => null];
    }
}

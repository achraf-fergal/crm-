@php
    $inputName = "settings[{$setting->key}]";
    $value = old("settings.{$setting->key}", $setting->value ?? '');
@endphp

<label class="form-label" for="input-{{ $setting->key }}">
    {{ $setting->label }}
</label>

@if($setting->type === 'text')
    <textarea class="form-control"
              id="input-{{ $setting->key }}"
              name="{{ $inputName }}"
              rows="3">{{ $value }}</textarea>

@elseif($setting->type === 'select')
    @php
        $options = $selectOptions[$setting->key] ?? [];
    @endphp
    <select class="form-select"
            id="input-{{ $setting->key }}"
            name="{{ $inputName }}">
        @foreach($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" {{ (string) $value === (string) $optionValue ? 'selected' : '' }}>
                {{ $optionLabel }}
            </option>
        @endforeach
    </select>

@elseif($setting->type === 'password')
    <input type="password"
           class="form-control"
           id="input-{{ $setting->key }}"
           name="{{ $inputName }}"
           placeholder="Laisser vide pour conserver la valeur actuelle">

@elseif($setting->type === 'boolean')
    <div class="form-check form-switch mt-2">
        <input type="checkbox"
               class="form-check-input"
               id="input-{{ $setting->key }}"
               name="{{ $inputName }}"
               value="1"
               {{ filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
        <label class="form-check-label" for="input-{{ $setting->key }}">
            {{ filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Activé' : 'Désactivé' }}
        </label>
    </div>

@elseif($setting->type === 'number')
    <input type="number"
           step="any"
           class="form-control"
           id="input-{{ $setting->key }}"
           name="{{ $inputName }}"
           value="{{ $value }}">

@else
    <input type="text"
           class="form-control"
           id="input-{{ $setting->key }}"
           name="{{ $inputName }}"
           value="{{ $value }}">
@endif

@if($setting->description)
    <div class="info-text">{{ $setting->description }}</div>
@endif

@error("settings.{$setting->key}")
    <div class="text-danger small">{{ $message }}</div>
@enderror

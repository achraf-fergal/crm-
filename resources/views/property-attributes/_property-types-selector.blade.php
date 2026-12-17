@php
    $isRestricted = $selectedTypeIds !== [];
    $prefix = $idPrefix ?? 'attr';
@endphp
<div class="mb-3" data-property-types-scope>
    <label class="form-label d-block {{ $small ?? false ? 'small' : '' }}">Types de biens applicables</label>
    <div class="form-check">
        <input
            id="{{ $prefix }}-types-all"
            class="form-check-input"
            type="radio"
            name="{{ $prefix }}_types_mode"
            value="all"
            data-types-mode="all"
            @checked(! $isRestricted)
        >
        <label class="form-check-label {{ $small ?? false ? 'small fw-semibold' : 'fw-semibold' }}" for="{{ $prefix }}-types-all">
            Tous les types de biens
        </label>
    </div>
    <div class="form-check mb-2">
        <input
            id="{{ $prefix }}-types-restricted"
            class="form-check-input"
            type="radio"
            name="{{ $prefix }}_types_mode"
            value="restricted"
            data-types-mode="restricted"
            @checked($isRestricted)
        >
        <label class="form-check-label {{ $small ?? false ? 'small' : '' }}" for="{{ $prefix }}-types-restricted">
            Restreindre à certains types uniquement
        </label>
    </div>
    <div class="border rounded p-2 bg-light-subtle" data-types-list @if(! $isRestricted) hidden @endif>
        <div class="row g-1">
            @foreach($propertyTypes as $type)
                <div class="col-6">
                    <div class="form-check">
                        <input
                            id="{{ $prefix }}-type-{{ $type->id }}"
                            class="form-check-input"
                            type="checkbox"
                            name="property_type_ids[]"
                            value="{{ $type->id }}"
                            data-type-checkbox
                            @checked(in_array((string) $type->id, $selectedTypeIds, true))
                            @disabled(! $isRestricted)
                        >
                        <label class="form-check-label small" for="{{ $prefix }}-type-{{ $type->id }}">{{ $type->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

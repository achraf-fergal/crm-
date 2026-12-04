@php
    $inputName = "settings[{$setting->key}]";
    $value = old("settings.{$setting->key}", $setting->value ?? '');
    $previewId = "preview-{$setting->key}";
@endphp

<label class="form-label" for="input-{{ $setting->key }}">
    {{ $setting->label }}
</label>

<div class="file-upload-zone">
    <div class="file-preview {{ $previewClass ?? '' }}">
        @if($value && Storage::disk('public')->exists($value))
            <img id="{{ $previewId }}"
                 src="{{ asset('storage/' . $value) }}?v={{ filemtime(storage_path('app/public/' . $value)) }}"
                 alt="{{ $setting->label }}">
        @else
            <img id="{{ $previewId }}"
                 src=""
                 alt="{{ $setting->label }}"
                 style="display:none;">
            <i class="bi bi-image default-preview-icon" style="font-size: 2rem; color: var(--settings-muted);"></i>
        @endif
    </div>

    <input type="file"
           id="input-{{ $setting->key }}"
           name="{{ $inputName }}"
           accept="image/*"
           data-preview="{{ $previewId }}"
           data-max-size="2097152">

    <button type="button"
            class="file-upload-btn"
            data-target="input-{{ $setting->key }}">
        <i class="bi bi-folder"></i>
        Choisir un fichier
    </button>

    <div class="file-name" id="input-{{ $setting->key }}-name"></div>

    <div class="file-upload-help">
        PNG • JPG • max 2 Mo
    </div>
</div>

@if($setting->description)
    <div class="info-text">{{ $setting->description }}</div>
@endif

@error("settings.{$setting->key}")
    <div class="text-danger small">{{ $message }}</div>
@enderror

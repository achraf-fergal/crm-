@extends('layouts.admin-pro')
@section('page-eyebrow', 'Configuration')
@section('page-title', 'Paramètres généraux')
@section('content')

<style>
    .settings-page {
        --settings-bg: #F8FAFC;
        --settings-card: #FFFFFF;
        --settings-border: #E5E7EB;
        --settings-title: #111827;
        --settings-text: #374151;
        --settings-muted: #6B7280;
        --settings-primary: #7C3AED;
        --settings-primary-dark: #6D28D9;
        --settings-primary-soft: #EDE9FE;
        --settings-danger: #DC2626;
        --settings-radius: 12px;
        --settings-input-height: 46px;
    }

    .settings-page {
        background: var(--settings-bg);
        padding-bottom: 100px;
    }

    /* Alertes */
    .settings-page .alert-success {
        background: #ECFDF5;
        border: 1px solid #A7F3D0;
        color: #059669;
        border-radius: var(--settings-radius);
    }

    .settings-page .alert-danger {
        background: #FEF2F2;
        border: 1px solid #FECACA;
        color: var(--settings-danger);
        border-radius: var(--settings-radius);
    }

    /* Onglets */
    .settings-tabs-wrapper {
        background: var(--settings-card);
        border: 1px solid var(--settings-border);
        border-radius: var(--settings-radius);
        padding: 8px;
        margin-bottom: 24px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .settings-tabs-wrapper::-webkit-scrollbar { height: 5px; }
    .settings-tabs-wrapper::-webkit-scrollbar-track { background: transparent; }
    .settings-tabs-wrapper::-webkit-scrollbar-thumb { background: #D1D5DB; border-radius: 10px; }

    .settings-tabs-wrapper .nav-tabs {
        border: none;
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
    }

    .settings-tabs-wrapper .nav-tabs .nav-link {
        border: 1px solid transparent;
        border-radius: 10px;
        padding: 10px 18px;
        font-weight: 600;
        font-size: .85rem;
        color: var(--settings-muted);
        display: flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        transition: all .2s ease;
        background: transparent;
    }

    .settings-tabs-wrapper .nav-tabs .nav-link:hover {
        background: var(--settings-primary-soft);
        color: var(--settings-primary);
        border-color: var(--settings-primary-soft);
    }

    .settings-tabs-wrapper .nav-tabs .nav-link.active {
        background: var(--settings-primary);
        color: #fff;
        border-color: var(--settings-primary);
        box-shadow: 0 4px 14px rgba(124, 58, 237, .28);
    }

    .settings-tabs-wrapper .nav-tabs .nav-link .tab-icon {
        font-size: 1rem;
        line-height: 1;
    }

    /* Cartes */
    .settings-card {
        background: var(--settings-card);
        border: 1px solid var(--settings-border);
        border-radius: var(--settings-radius);
        overflow: hidden;
        margin-bottom: 20px;
    }

    .settings-card-header {
        background: var(--settings-card);
        border-bottom: 1px solid var(--settings-border);
        padding: 18px 22px;
        font-weight: 700;
        font-size: .95rem;
        color: var(--settings-title);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .settings-card-body {
        padding: 24px;
    }

    /* Formulaires */
    .settings-page .form-label {
        font-size: .78rem;
        font-weight: 600;
        color: var(--settings-muted);
        margin-bottom: 6px;
        display: block;
    }

    .settings-page .form-control,
    .settings-page .form-select {
        border: 1px solid var(--settings-border);
        border-radius: 10px;
        background: #fff;
        color: var(--settings-text);
        padding: 10px 14px;
        font-size: .9rem;
        height: var(--settings-input-height);
        transition: all .15s ease;
    }

    .settings-page .form-control:focus,
    .settings-page .form-select:focus {
        border-color: var(--settings-primary);
        box-shadow: 0 0 0 3px rgba(124, 58, 237, .12);
        background: #fff;
    }

    .settings-page textarea.form-control {
        min-height: 92px;
        height: auto;
        resize: vertical;
    }

    .settings-page .form-check-input {
        width: 2.25em;
        height: 1.15em;
        cursor: pointer;
    }

    .settings-page .form-check-input:checked {
        background-color: var(--settings-primary);
        border-color: var(--settings-primary);
    }

    .settings-page .form-check-label {
        font-size: .85rem;
        color: var(--settings-text);
        padding-left: 6px;
    }

    /* Upload de fichiers */
    .file-upload-zone {
        border: 1px dashed var(--settings-border);
        border-radius: var(--settings-radius);
        background: #FAFAFA;
        padding: 20px;
        text-align: center;
        transition: all .15s ease;
    }

    .file-upload-zone:hover {
        border-color: var(--settings-primary);
        background: var(--settings-primary-soft);
    }

    .file-preview {
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
        border-radius: var(--settings-radius);
        background: #fff;
        border: 1px solid var(--settings-border);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .file-preview img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .file-preview.favicon-preview {
        width: 64px;
        height: 64px;
    }

    .file-upload-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #fff;
        border: 1px solid var(--settings-border);
        border-radius: 999px;
        padding: 8px 18px;
        font-size: .85rem;
        font-weight: 600;
        color: var(--settings-text);
        cursor: pointer;
        transition: all .15s ease;
    }

    .file-upload-btn:hover {
        border-color: var(--settings-primary);
        color: var(--settings-primary);
        background: var(--settings-primary-soft);
    }

    .file-upload-help {
        font-size: .75rem;
        color: var(--settings-muted);
        margin-top: 10px;
    }

    .file-name {
        font-size: .8rem;
        color: var(--settings-muted);
        margin-top: 8px;
        min-height: 1.2em;
    }

    .settings-page input[type="file"] {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    /* Info / erreurs */
    .settings-page .info-text {
        font-size: .78rem;
        color: var(--settings-muted);
        margin-top: 6px;
    }

    .settings-page .text-danger.small {
        font-size: .78rem;
        margin-top: 6px;
    }

    /* Section vide */
    .settings-page .empty-state {
        color: var(--settings-muted);
        text-align: center;
        padding: 40px 0;
    }

    /* Barre d'actions sticky */
    .settings-actions-bar {
        position: sticky;
        bottom: 0;
        left: 0;
        right: 0;
        background: var(--settings-card);
        border-top: 1px solid var(--settings-border);
        padding: 16px 24px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        z-index: 100;
        border-radius: 0 0 var(--settings-radius) var(--settings-radius);
        margin-top: 8px;
    }

    .settings-actions-bar .hint {
        font-size: .8rem;
        color: var(--settings-muted);
        margin-right: auto;
    }

    .btn-settings-save {
        background: var(--settings-primary);
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 26px;
        font-size: .9rem;
        transition: all .15s ease;
    }

    .btn-settings-save:hover {
        background: var(--settings-primary-dark);
        color: #fff;
        box-shadow: 0 4px 14px rgba(124, 58, 237, .28);
    }

    .btn-settings-cancel {
        background: #fff;
        border: 1px solid var(--settings-border);
        color: var(--settings-text);
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 22px;
        font-size: .9rem;
        transition: all .15s ease;
    }

    .btn-settings-cancel:hover {
        background: #F3F4F6;
        border-color: #D1D5DB;
    }

    .btn-maintenance {
        border: none;
        border-radius: 999px;
        font-weight: 600;
        padding: 10px 22px;
        font-size: .9rem;
    }

    .btn-maintenance.on { background: var(--settings-danger); color: #fff; }
    .btn-maintenance.on:hover { background: #B91C1C; }
    .btn-maintenance.off { background: #059669; color: #fff; }
    .btn-maintenance.off:hover { background: #047857; }

    .status-badge {
        font-weight: 600;
        font-size: .8rem;
        padding: 6px 12px;
        border-radius: 999px;
    }

    .status-badge.on { background: #FEF2F2; color: var(--settings-danger); }
    .status-badge.off { background: #ECFDF5; color: #059669; }

    @media (max-width: 767.98px) {
        .settings-tabs-wrapper .nav-tabs .nav-link {
            padding: 9px 14px;
            font-size: .8rem;
        }
        .settings-actions-bar {
            flex-wrap: wrap;
            justify-content: center;
        }
        .settings-actions-bar .hint {
            width: 100%;
            text-align: center;
            margin-right: 0;
            margin-bottom: 6px;
        }
    }
</style>

<div class="container-fluid settings-page">

    <form method="POST"
          action="{{ route('settings.update') }}"
          enctype="multipart/form-data"
          id="settingsForm">

        @csrf
        @method('PUT')

        <!-- Onglets modernes -->
        <div class="settings-tabs-wrapper">
            <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                @foreach($groups as $groupKey => $groupLabel)
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                                id="tab-{{ $groupKey }}-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#tab-{{ $groupKey }}"
                                type="button"
                                role="tab"
                                aria-controls="tab-{{ $groupKey }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                            @switch($groupKey)
                                @case('general') <span class="tab-icon">⚙️</span> @break
                                @case('regional') <span class="tab-icon">🌍</span> @break
                                @case('notifications') <span class="tab-icon">🔔</span> @break
                                @case('backup') <span class="tab-icon">💾</span> @break
                                @case('maintenance') <span class="tab-icon">🛠️</span> @break
                                @case('smtp') <span class="tab-icon">📧</span> @break
                                @default <span class="tab-icon">⚙️</span>
                            @endswitch
                            {{ $groupLabel }}
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="tab-content" id="settingsTabsContent">
            @foreach($groups as $groupKey => $groupLabel)
                @php
                    $groupSettings = $settings->filter(function($setting) use ($groupKey) {
                        return $setting->group === $groupKey;
                    })->sortBy('sort_order');
                @endphp

                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}"
                     id="tab-{{ $groupKey }}"
                     role="tabpanel"
                     aria-labelledby="tab-{{ $groupKey }}-tab">

                    @if($groupKey === 'general')
                        {{-- Onglet Général : mise en page spécifique --}}
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="settings-card">
                                    <div class="settings-card-header">
                                        <i class="bi bi-info-circle"></i>
                                        Informations générales
                                    </div>
                                    <div class="settings-card-body">
                                        <div class="row g-3">
                                            @foreach(['site_name','site_phone','site_email','site_address','site_description','site_mission','site_history','site_team'] as $fieldKey)
                                                @php
                                                    $setting = $groupSettings->firstWhere('key', $fieldKey);
                                                @endphp
                                                @if($setting)
                                                    <div class="col-12">
                                                        @include('settings.partials.field', ['setting' => $setting])
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="settings-card">
                                    <div class="settings-card-header">
                                        <i class="bi bi-image"></i>
                                        Logo
                                    </div>
                                    <div class="settings-card-body">
                                        @php $logoSetting = $groupSettings->firstWhere('key', 'site_logo'); @endphp
                                        @if($logoSetting)
                                            @include('settings.partials.file-field', ['setting' => $logoSetting, 'previewClass' => ''])
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="settings-card">
                                    <div class="settings-card-header">
                                        <i class="bi bi-sliders"></i>
                                        Préférences
                                    </div>
                                    <div class="settings-card-body">
                                        <div class="row g-3">
                                            @foreach(['theme_mode'] as $fieldKey)
                                                @php
                                                    $setting = $groupSettings->firstWhere('key', $fieldKey);
                                                @endphp
                                                @if($setting)
                                                    <div class="col-md-6">
                                                        @include('settings.partials.field', ['setting' => $setting])
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="settings-card">
                                    <div class="settings-card-header">
                                        <i class="bi bi-flag"></i>
                                        Favicon
                                    </div>
                                    <div class="settings-card-body">
                                        @php $faviconSetting = $groupSettings->firstWhere('key', 'site_favicon'); @endphp
                                        @if($faviconSetting)
                                            @include('settings.partials.file-field', ['setting' => $faviconSetting, 'previewClass' => 'favicon-preview'])
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Autres onglets : rendu dynamique classique --}}
                        <div class="settings-card">
                            <div class="settings-card-header">
                                @switch($groupKey)
                                    @case('regional') <i class="bi bi-globe"></i> @break
                                    @case('notifications') <i class="bi bi-bell"></i> @break
                                    @case('backup') <i class="bi bi-cloud-arrow-up"></i> @break
                                    @case('maintenance') <i class="bi bi-tools"></i> @break
                                    @case('smtp') <i class="bi bi-envelope-at"></i> @break
                                    @default <i class="bi bi-sliders"></i>
                                @endswitch
                                {{ $groupLabel }}
                            </div>
                            <div class="settings-card-body">
                                @if($groupKey === 'maintenance')
                                    @can('maintenance.manage')
                                        <div class="maintenance-actions mb-4">
                                            @php
                                                $isDown = app()->isDownForMaintenance();
                                            @endphp

                                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                                <span class="status-badge {{ $isDown ? 'on' : 'off' }}">
                                                    {{ $isDown ? 'Maintenance activée' : 'Maintenance désactivée' }}
                                                </span>

                                                @if($isDown)
                                                    <button type="button" class="btn btn-maintenance off"
                                                            onclick="submitMaintenance('disable')">
                                                        <i class="bi bi-power"></i> Désactiver la maintenance
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-maintenance on"
                                                            onclick="submitMaintenance('enable')">
                                                        <i class="bi bi-power"></i> Activer la maintenance
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endcan
                                @endif

                                <div class="row g-3">
                                    @forelse($groupSettings as $setting)
                                        <div class="col-md-6 {{ in_array($setting->type, ['text', 'file']) ? 'col-12' : '' }}">
                                            @include('settings.partials.field', ['setting' => $setting])
                                        </div>
                                    @empty
                                        <div class="col-12 empty-state">
                                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                            Aucun paramètre dans ce groupe.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Barre d'actions sticky -->
        <div class="settings-actions-bar">
            <span class="hint d-none d-md-block">
                <i class="bi bi-info-circle"></i>
                Tous les changements ne sont pas enregistrés.
            </span>
            @can('settings.edit')
                <button type="button" class="btn btn-settings-cancel" onclick="document.getElementById('settingsForm').reset()">
                    Annuler
                </button>
                <button type="submit" class="btn btn-settings-save">
                    <i class="bi bi-check-circle-fill"></i>
                    Enregistrer
                </button>
            @endcan
        </div>

    </form>

    @can('maintenance.manage')
        <form id="maintenanceEnableForm" method="POST" action="{{ route('settings.maintenance.enable') }}" style="display:none;">
            @csrf
        </form>

        <form id="maintenanceDisableForm" method="POST" action="{{ route('settings.maintenance.disable') }}" style="display:none;">
            @csrf
        </form>

        <script>
            function submitMaintenance(action) {
                if (!confirm(action === 'enable'
                    ? 'Activer le mode maintenance ? Le site deviendra inaccessible pour les utilisateurs non autorisés.'
                    : 'Désactiver le mode maintenance ?')) {
                    return;
                }

                const form = document.getElementById(action === 'enable' ? 'maintenanceEnableForm' : 'maintenanceDisableForm');

                const message = document.getElementById('input-maintenance_message')?.value || '';
                const ips = document.getElementById('input-maintenance_allowed_ips')?.value || '';
                const endTime = document.getElementById('input-maintenance_end_time')?.value || '';

                const fields = [
                    { name: 'settings[maintenance_message]', value: message },
                    { name: 'settings[maintenance_allowed_ips]', value: ips },
                    { name: 'settings[maintenance_end_time]', value: endTime },
                ];

                fields.forEach(field => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = field.name;
                    input.value = field.value;
                    form.appendChild(input);
                });

                form.submit();
            }
        </script>
    @endcan

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Uploads personnalisés
            document.querySelectorAll('.file-upload-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const input = document.getElementById(this.dataset.target);
                    if (input) input.click();
                });
            });

            document.querySelectorAll('input[type="file"]').forEach(function (input) {
                input.addEventListener('change', function () {
                    const nameEl = document.getElementById(this.id + '-name');
                    const file = this.files && this.files.length ? this.files[0] : null;

                    if (!file) {
                        if (nameEl) nameEl.textContent = '';
                        return;
                    }

                    // Vérification taille max (2 Mo par défaut)
                    const maxSize = parseInt(this.dataset.maxSize || '0', 10);
                    if (maxSize && file.size > maxSize) {
                        alert('Le fichier dépasse la taille maximale autorisée (' + (maxSize / 1024 / 1024) + ' Mo).');
                        this.value = '';
                        if (nameEl) nameEl.textContent = '';
                        return;
                    }

                    if (nameEl) nameEl.textContent = file.name;

                    // Aperçu local immédiat
                    const previewId = this.dataset.preview;
                    if (previewId) {
                        const reader = new FileReader();
                        reader.onload = function (e) {
                            const img = document.getElementById(previewId);
                            if (img) {
                                img.src = e.target.result;
                                img.style.display = 'block';
                            }
                            // Masquer l'icône par défaut s'il y en a une
                            const wrapper = img?.closest('.file-preview');
                            const icon = wrapper?.querySelector('.default-preview-icon');
                            if (icon) icon.style.display = 'none';
                        };
                        reader.readAsDataURL(file);
                    }
                });
            });
        });
    </script>

</div>

@endsection

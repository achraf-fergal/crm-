@extends('layouts.admin-pro')

@section('page-eyebrow', 'Gestion documentaire')
@section('page-title', 'Nouveau document')

@section('content')

<style>
    .form-page{ --emerald:#1F4739; --gold:#C9A227; --line:#E4E4DE; --porcelain:#F6F6F3; }
    .form-page .card{ border:1px solid var(--line); border-radius:14px; border-left:3px solid var(--gold); }
    .form-page .form-control, .form-page .form-select{ border:1px solid var(--line); border-radius:10px; background:var(--porcelain); }
    .form-page .form-control:focus, .form-page .form-select:focus{ border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff; }
    .form-page .btn-back{ color:#6B756E; font-weight:600; text-decoration:none; }
    .form-page .btn-back:hover{ color:var(--emerald); }
    .form-page .btn-primary{ background:var(--gold); border:none; color:var(--emerald); font-weight:700; border-radius:999px; padding:10px 22px; }
</style>

<div class="container-fluid form-page">
    <div class="mb-3">
        <a href="{{ route('documents.index') }}" class="btn-back"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
    </div>
    <div class="card">
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data">
                @include('documents._form')
            </form>
        </div>
    </div>
</div>

<script>
    (function(){
        const typeSelect = document.getElementById('documentable_type');
        const idSelect = document.getElementById('documentable_id');

        const clients = @json($clients->map(fn($c) => ['id' => $c->id, 'label' => $c->full_name ?? (($c->last_name ?? '') . ' ' . ($c->first_name ?? ''))]));
        const properties = @json($properties->map(fn($p) => ['id' => $p->id, 'label' => $p->reference ?? ('Bien #' . $p->id)]));
        const transactions = @json($transactions->map(fn($t) => ['id' => $t->id, 'label' => ($t->reference ?? ('Transaction #' . $t->id)) . ($t->client ? ' — ' . ($t->client->full_name ?? '') : '')]));
        const appointments = @json($appointments->map(fn($a) => ['id' => $a->id, 'label' => ($a->reference ?? ('RDV #' . $a->id)) . ($a->client ? ' — ' . ($a->client->full_name ?? '') : '')]));
        const projects = @json($projects->map(fn($p) => ['id' => $p->id, 'label' => $p->reference . ' — ' . $p->label]));

        const options = {
            'App\\Models\\Client': clients,
            'App\\Models\\Property': properties,
            'App\\Models\\Transaction': transactions,
            'App\\Models\\Appointment': appointments,
            'App\\Models\\Project': projects,
        };

        const preselectedId = {{ $preselected['id'] ?? 'null' }};

        function fillSelect() {
            const type = typeSelect.value;
            idSelect.innerHTML = '<option value="">Choisir...</option>';

            if (!type || !options[type]) return;

            options[type].forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = item.label;
                if (item.id == preselectedId) opt.selected = true;
                idSelect.appendChild(opt);
            });
        }

        typeSelect.addEventListener('change', fillSelect);
        fillSelect();
    })();
</script>

@endsection

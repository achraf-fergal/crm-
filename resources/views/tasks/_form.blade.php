@php
$selectedUser = old('assigned_to', isset($task) ? $task->assigned_to : (request('assigned_to') ?? auth()->id()));
$taskableType = old('taskable_type', isset($task) && $task->taskable_type ? match(class_basename($task->taskable_type)) {
    'Client' => 'client',
    'Property' => 'property',
    'Transaction' => 'transaction',
    'Appointment' => 'appointment',
    default => ''
} : '');
$taskableId = old('taskable_id', isset($task) ? $task->taskable_id : '');
@endphp

<div class="row">

    {{-- Titre --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Titre <span class="text-danger">*</span>
        </label>
        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
            value="{{ old('title', $task->title ?? '') }}" placeholder="Ex : Contacter Ahmed pour la signature">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Responsable --}}
    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">
            Responsable <span class="text-danger">*</span>
        </label>
        <select name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
            <option value="">-- Choisir --</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" {{ $selectedUser == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
            @endforeach
        </select>
        @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Date limite --}}
    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">
            Date limite <span class="text-danger">*</span>
        </label>
        <input type="datetime-local" name="due_date" class="form-control @error('due_date') is-invalid @enderror"
            value="{{ old('due_date', isset($task) && $task->due_date ? $task->due_date->format('Y-m-d\\TH:i') : '') }}">
        @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Priorité --}}
    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">
            Priorité <span class="text-danger">*</span>
        </label>
        <select name="priority" class="form-select @error('priority') is-invalid @enderror">
            <option value="faible" {{ old('priority', $task->priority ?? 'normale') == 'faible' ? 'selected' : '' }}>Faible</option>
            <option value="normale" {{ old('priority', $task->priority ?? 'normale') == 'normale' ? 'selected' : '' }}>Normale</option>
            <option value="haute" {{ old('priority', $task->priority ?? '') == 'haute' ? 'selected' : '' }}>Haute</option>
            <option value="urgente" {{ old('priority', $task->priority ?? '') == 'urgente' ? 'selected' : '' }}>Urgente</option>
        </select>
        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Statut --}}
    <div class="col-md-3 mb-3">
        <label class="form-label fw-semibold">
            Statut <span class="text-danger">*</span>
        </label>
        <select name="status" class="form-select @error('status') is-invalid @enderror">
            <option value="à faire" {{ old('status', $task->status ?? 'à faire') == 'à faire' ? 'selected' : '' }}>À faire</option>
            <option value="en cours" {{ old('status', $task->status ?? '') == 'en cours' ? 'selected' : '' }}>En cours</option>
            <option value="terminée" {{ old('status', $task->status ?? '') == 'terminée' ? 'selected' : '' }}>Terminée</option>
            <option value="annulée" {{ old('status', $task->status ?? '') == 'annulée' ? 'selected' : '' }}>Annulée</option>
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    {{-- Lié à --}}
    <div class="col-md-6 mb-3">
        <label class="form-label fw-semibold">
            Lié à
        </label>
        <div class="row g-2">
            <div class="col-md-5">
                <select name="taskable_type" id="taskable_type" class="form-select">
                    @php
                        $preselectedType = old('taskable_type', $preselected['type'] ?? $taskableType ?? '');
                    @endphp
                    <option value="" {{ $preselectedType == '' ? 'selected' : '' }}>Aucun</option>
                    <option value="client" {{ $preselectedType == 'client' ? 'selected' : '' }}>Client</option>
                    <option value="property" {{ $preselectedType == 'property' ? 'selected' : '' }}>Bien</option>
                    <option value="transaction" {{ $preselectedType == 'transaction' ? 'selected' : '' }}>Transaction</option>
                    <option value="appointment" {{ $preselectedType == 'appointment' ? 'selected' : '' }}>Rendez-vous</option>
                </select>
            </div>
            <div class="col-md-7">
                <select name="taskable_id" id="taskable_id" class="form-select">
                    <option value="">-- Sélectionner --</option>
                    @foreach($clients as $client)
                        <option value="{{ $client->id }}" data-type="client" {{ $taskableId == $client->id && $preselectedType == 'client' ? 'selected' : '' }}>
                            [Client] {{ $client->first_name }} {{ $client->last_name }}
                        </option>
                    @endforeach
                    @foreach($properties as $property)
                        <option value="{{ $property->id }}" data-type="property" {{ $taskableId == $property->id && $preselectedType == 'property' ? 'selected' : '' }}>
                            [Bien] {{ $property->reference }}
                        </option>
                    @endforeach
                    @foreach($transactions as $transaction)
                        <option value="{{ $transaction->id }}" data-type="transaction" {{ $taskableId == $transaction->id && $preselectedType == 'transaction' ? 'selected' : '' }}>
                            [Transaction] {{ $transaction->reference }}
                        </option>
                    @endforeach
                    @foreach($appointments as $appointment)
                        <option value="{{ $appointment->id }}" data-type="appointment" {{ $taskableId == $appointment->id && $preselectedType == 'appointment' ? 'selected' : '' }}>
                            [RDV] {{ $appointment->reference }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('taskable_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    {{-- Description --}}
    <div class="col-md-12 mb-4">
        <label class="form-label fw-semibold">
            Description
        </label>
        <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror"
            placeholder="Décrivez l'action à effectuer...">{{ old('description', $task->description ?? '') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

</div>

<hr>

<div class="d-flex justify-content-end gap-2">
    <a href="{{ route('tasks.index') }}" class="btn btn-secondary">
        <i class="bi bi-x-circle"></i> Annuler
    </a>
    <button type="submit" class="btn btn-add">
        <i class="bi bi-check-circle"></i>
        {{ isset($task) ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
</div>

<script>
    (function(){
        var typeSelect = document.getElementById('taskable_type');
        var idSelect = document.getElementById('taskable_id');
        if (!typeSelect || !idSelect) return;

        function filterOptions() {
            var type = typeSelect.value;
            Array.from(idSelect.options).forEach(function(option) {
                if (!option.value) return;
                option.style.display = option.dataset.type === type ? 'block' : 'none';
            });
            if (idSelect.selectedOptions[0] && idSelect.selectedOptions[0].dataset.type !== type) {
                idSelect.value = '';
            }
        }

        typeSelect.addEventListener('change', filterOptions);
        filterOptions();
    })();
</script>

@extends('layouts.admin-pro')

@section('page-eyebrow', 'Demande')
@section('page-title', $inquiry->reference)

@php
$statusColor = match ($inquiry->status) {
    'new' => '#2563EB',
    'assigned' => '#0D6EFD',
    'contacted' => '#7C3AED',
    'in_progress' => '#D97706',
    'reschedule_requested' => '#F59E0B',
    'converted' => '#059669',
    'processed' => '#10B981',
    'cancelled' => '#DC2626',
    default => '#64748B',
};

$types = [
    'contact' => ['label' => 'Contact', 'icon' => 'ri-mail-line'],
    'visit' => ['label' => 'Visite', 'icon' => 'ri-calendar-check-line'],
    'info_project' => ['label' => 'Info projet', 'icon' => 'ri-building-line'],
    'info_property' => ['label' => 'Info bien', 'icon' => 'ri-home-line'],
];

$isAdmin = auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']);
$isAssignedCommercial = auth()->id() === $inquiry->assigned_to;
$canManage = $isAdmin || $isAssignedCommercial;
@endphp

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center"
                 style="width:56px;height:56px;background:{{ $statusColor }}15;color:{{ $statusColor }};">
                <i class="{{ $types[$inquiry->inquiry_type]['icon'] ?? 'ri-question-line' }} fs-4"></i>
            </div>
            <div>
                <span class="badge mb-1" style="background:{{ $statusColor }}20; color:{{ $statusColor }};">
                    {{ $statuses[$inquiry->status] ?? $inquiry->status }}
                </span>
                <div class="text-muted small">Créée le {{ $inquiry->created_at->format('d/m/Y H:i') }}</div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ri-arrow-left-line me-1"></i>Retour
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Colonne principale --}}
        <div class="col-lg-8">

            {{-- Informations de la demande --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-file-info-line me-2 text-primary"></i>Informations de la demande</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Type</div>
                            <div class="fw-medium d-flex align-items-center gap-2">
                                <i class="{{ $types[$inquiry->inquiry_type]['icon'] ?? 'ri-question-line' }} text-muted"></i>
                                {{ $types[$inquiry->inquiry_type]['label'] ?? $inquiry->inquiry_type }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Sujet</div>
                            <div class="fw-medium">{{ $inquiry->subject ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Source</div>
                            <div class="fw-medium">{{ $inquiry->client?->source ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">Commercial affecté</div>
                            <div class="fw-medium">{{ $inquiry->assignedTo?->name ?? 'Non affecté' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted text-uppercase mb-1">Message</div>
                            <div class="p-3 rounded-3 bg-light border">
                                {{ $inquiry->message ?? 'Aucun message.' }}
                            </div>
                        </div>
                        @if($inquiry->inquiry_type === 'visit' || $inquiry->preferred_date || $inquiry->preferred_time)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Date souhaitée</div>
                                <div class="fw-medium">{{ $inquiry->preferred_date?->format('d/m/Y') ?? 'Non précisée' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Heure souhaitée</div>
                                <div class="fw-medium">{{ $inquiry->preferred_time ?? 'Non précisée' }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Prospect lié --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="ri-user-line me-2 text-primary"></i>Prospect lié</h5>
                    @if($inquiry->client)
                        <a href="{{ route('clients.show', $inquiry->client) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ri-user-search-line me-1"></i>Voir la fiche
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if($inquiry->client)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Nom</div>
                                <div class="fw-medium">{{ $inquiry->client->full_name }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Téléphone</div>
                                <div class="fw-medium">{{ $inquiry->client->phone }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Email</div>
                                <div class="fw-medium">{{ $inquiry->client->email ?? '—' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence client</div>
                                <div class="fw-medium">{{ $inquiry->client->reference ?? '—' }}</div>
                            </div>
                        </div>
                    @else
                        <p class="text-muted mb-0">Aucun prospect lié.</p>
                    @endif
                </div>
            </div>

            {{-- Bien / Projet concerné --}}
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-building-line me-2 text-primary"></i>Projet / Bien concerné</h5>
                </div>
                <div class="card-body">
                    @if($inquiry->property)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Bien</div>
                                <div class="fw-medium">{{ $inquiry->property->title }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence</div>
                                <div class="fw-medium">{{ $inquiry->property->reference }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Prix</div>
                                <div class="fw-medium">{{ number_format($inquiry->property->price, 0, ',', ' ') }} DH</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Surface</div>
                                <div class="fw-medium">{{ $inquiry->property->surface ? number_format($inquiry->property->surface, 2, ',', ' ') . ' m²' : '—' }}</div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('public.properties.show', $inquiry->property->reference) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ri-external-link-line me-1"></i>Voir sur le portail
                            </a>
                        </div>
                    @elseif($inquiry->project)
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Projet</div>
                                <div class="fw-medium">{{ $inquiry->project->label }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Référence</div>
                                <div class="fw-medium">{{ $inquiry->project->reference }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Ville</div>
                                <div class="fw-medium">{{ $inquiry->project->city ?? '—' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">Adresse</div>
                                <div class="fw-medium">{{ $inquiry->project->address ?? '—' }}</div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="{{ route('public.projects.show', $inquiry->project->reference) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="ri-external-link-line me-1"></i>Voir sur le portail
                            </a>
                        </div>
                    @else
                        <p class="text-muted mb-0">Aucun projet ou bien associé.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Gestion de la demande --}}
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-settings-3-line me-2 text-primary"></i>Gestion</h5>
                </div>
                <div class="card-body">

                    {{-- Affectation (admin/super admin uniquement, statut new) --}}
                    @can('update', $inquiry)
                    @if($inquiry->isNew() && $isAdmin)
                        <form action="{{ route('inquiries.assign', $inquiry) }}" method="POST" class="mb-4">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small text-muted">Affecter à un commercial</label>
                                <select name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror" required>
                                    <option value="">Choisir un commercial</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ old('assigned_to') == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ri-user-add-line me-1"></i>Affecter
                            </button>
                        </form>
                    @endif
                    @endcan

                    {{-- Actions commerciales (commercial assigné ou admin) --}}
                    @can('update', $inquiry)
                    @if($canManage)
                        <div class="d-grid gap-2 mb-4">
                            @if($inquiry->isVisit())
                                {{-- Actions RDV --}}
                                @if($inquiry->canBeProcessed())
                                    <form action="{{ route('inquiries.confirm', $inquiry) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100"
                                                onclick="return confirm('Confirmer ce rendez-vous ? Un rendez-vous sera créé automatiquement.')">
                                            <i class="ri-calendar-check-line me-1"></i>Confirmer le rendez-vous
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-warning w-100" data-bs-toggle="modal" data-bs-target="#proposeDateModal">
                                        <i class="ri-calendar-schedule-line me-1"></i>Proposer une autre date
                                    </button>
                                @endif

                                @if($inquiry->canBeCancelled())
                                    <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                        <i class="ri-close-circle-line me-1"></i>Annuler / Refuser
                                    </button>
                                @endif

                            @elseif($inquiry->isCommunication())
                                {{-- Actions contact / info --}}
                                @if($inquiry->canBeCommunicated())
                                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#respondEmailModal">
                                        <i class="ri-mail-send-line me-1"></i>Répondre par email
                                    </button>

                                    <button type="button" class="btn btn-info w-100 text-white" data-bs-toggle="modal" data-bs-target="#callModal">
                                        <i class="ri-phone-line me-1"></i>Appeler
                                    </button>

                                    <form action="{{ route('inquiries.markProcessed', $inquiry) }}" method="POST" x-data="{ showNotes: false }">
                                        @csrf
                                        <div class="mb-2">
                                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Notes du traitement (optionnel)"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="ri-check-line me-1"></i>Marquer comme traité
                                        </button>
                                    </form>
                                @endif

                                @if($inquiry->canBeClosed())
                                    <form action="{{ route('inquiries.close', $inquiry) }}" method="POST">
                                        @csrf
                                        <div class="mb-2">
                                            <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Motif de fermeture (optionnel)"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-outline-secondary w-100">
                                            <i class="ri-lock-line me-1"></i>Fermer la demande
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endif
                    @endcan

                    {{-- État : traité / fermé pour contact/info --}}
                    @if($inquiry->isProcessed() || $inquiry->isClosed())
                        <div class="alert {{ $inquiry->isClosed() ? 'alert-secondary' : 'alert-success' }} mb-4">
                            <h6 class="alert-heading">
                                <i class="{{ $inquiry->isClosed() ? 'ri-lock-line' : 'ri-check-line' }} me-1"></i>
                                {{ $inquiry->isClosed() ? 'Demande fermée' : 'Demande traitée' }}
                            </h6>
                            <hr class="my-2">
                            <div class="small mb-1">{{ $inquiry->processed_at?->format('d/m/Y H:i') ?? '—' }}</div>
                        </div>
                    @endif

                    {{-- État : proposition en attente --}}
                    @if($inquiry->isRescheduleRequested())
                        <div class="alert alert-warning mb-4">
                            <h6 class="alert-heading"><i class="ri-time-line me-1"></i>Proposition envoyée au client</h6>
                            <hr class="my-2">
                            <div class="small mb-1"><strong>Nouvelle date proposée :</strong> {{ $inquiry->proposed_date?->format('d/m/Y') }}</div>
                            <div class="small mb-1"><strong>Nouvelle heure proposée :</strong> {{ $inquiry->proposed_time ? substr($inquiry->proposed_time, 0, 5) : '—' }}</div>
                            @if($inquiry->proposed_message)
                                <div class="small mb-1"><strong>Message :</strong> {{ $inquiry->proposed_message }}</div>
                            @endif
                        </div>
                    @endif

                    {{-- État : converti --}}
                    @if($inquiry->isConverted())
                        <div class="alert alert-success mb-4">
                            <h6 class="alert-heading"><i class="ri-check-line me-1"></i>Rendez-vous confirmé</h6>
                            <hr class="my-2">
                            <div class="small mb-1">Un rendez-vous a été créé à partir de cette demande.</div>
                            @php
                                $appointment = $inquiry->client?->appointments()
                                    ->where('property_id', $inquiry->property_id)
                                    ->where('appointment_date', $inquiry->preferred_date)
                                    ->latest()
                                    ->first();
                            @endphp
                            @if($appointment)
                                <a href="{{ route('appointments.show', $appointment) }}" class="btn btn-sm btn-outline-success w-100">
                                    <i class="ri-eye-line me-1"></i>Voir le rendez-vous
                                </a>
                            @endif
                        </div>
                    @endif

                    {{-- État : annulé --}}
                    @if($inquiry->isCancelled())
                        <div class="alert alert-danger mb-4">
                            <h6 class="alert-heading"><i class="ri-close-circle-line me-1"></i>Demande annulée</h6>
                            <hr class="my-2">
                            @if($inquiry->cancellation_reason)
                                <div class="small"><strong>Motif :</strong> {{ $inquiry->cancellation_reason }}</div>
                            @endif
                        </div>
                    @endif

                    {{-- Administration avancée : statut et notes (admin) --}}
                    @can('update', $inquiry)
                    @if($isAdmin)
                        <hr class="my-4">
                        <form action="{{ route('inquiries.update', $inquiry) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label small text-muted">Statut manuel</label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    @foreach($statuses as $key => $label)
                                        <option value="{{ $key }}" {{ old('status', $inquiry->status) == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small text-muted">Notes internes</label>
                                <textarea name="notes" rows="4" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $inquiry->notes) }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="ri-save-line me-1"></i>Enregistrer les modifications
                            </button>
                        </form>
                    @endif
                    @endcan

                    @can('inquiries.delete')
                        <hr class="my-4">
                        <form action="{{ route('inquiries.destroy', $inquiry) }}" method="POST" onsubmit="return confirm('Supprimer cette demande ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="ri-delete-bin-line me-1"></i>Supprimer la demande
                            </button>
                        </form>
                    @endcan
                </div>
            </div>

            {{-- Historique --}}
            <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-header bg-transparent border-bottom-0 pt-4 ps-4">
                    <h5 class="card-title mb-0"><i class="ri-history-line me-2 text-primary"></i>Historique</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-3 mb-3">
                        <div class="flex-shrink-0 mt-1" style="width:10px;height:10px;border-radius:50%;background:{{ $statusColor }};"></div>
                        <div>
                            <div class="small fw-medium">Demande créée</div>
                            <div class="small text-muted">{{ $inquiry->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                    </div>

                    @php
                        $activityLabels = [
                            'assigned' => 'Affectation à un commercial',
                            'confirmed' => 'Rendez-vous confirmé',
                            'proposed_date' => 'Nouvelle date proposée',
                            'cancelled' => 'Demande annulée',
                            'marked_processed' => 'Marqué comme traité',
                            'closed' => 'Demande fermée',
                            'responded_email' => 'Réponse envoyée par email',
                            'called' => 'Appel téléphonique enregistré',
                        ];
                        $activityColors = [
                            'assigned' => '#0D6EFD',
                            'confirmed' => '#059669',
                            'proposed_date' => '#F59E0B',
                            'cancelled' => '#DC2626',
                            'marked_processed' => '#10B981',
                            'closed' => '#64748B',
                            'responded_email' => '#2563EB',
                            'called' => '#0891B2',
                        ];
                    @endphp

                    @forelse($inquiry->activities as $activity)
                        <div class="d-flex gap-3 mb-3">
                            <div class="flex-shrink-0 mt-1" style="width:10px;height:10px;border-radius:50%;background:{{ $activityColors[$activity->action] ?? '#64748B' }};"></div>
                            <div class="flex-grow-1">
                                <div class="small fw-medium">{{ $activityLabels[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action)) }}</div>
                                <div class="small text-muted">{{ $activity->created_at->format('d/m/Y H:i') }}</div>
                                @if($activity->user)
                                    <div class="small text-muted">Par {{ $activity->user->name }}</div>
                                @endif
                                @if($activity->notes)
                                    <div class="small mt-1 p-2 rounded-2 bg-light border">{{ $activity->notes }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Aucune action enregistrée.</p>
                    @endforelse
                </div>
            </div>

            {{-- Notes internes --}}
            <div class="card border-0 shadow-sm mt-4" style="border-radius:var(--radius-lg); background:var(--surface);">
                <div class="card-body">
                    @include('components.notes-section', ['noteable' => $inquiry, 'type' => 'inquiry'])
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal : Proposer une autre date --}}
@can('update', $inquiry)
@if($inquiry->canBeProcessed() && $canManage)
<div class="modal fade" id="proposeDateModal" tabindex="-1" aria-labelledby="proposeDateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.proposeDate', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="proposeDateModalLabel">Proposer une autre date</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nouvelle date</label>
                        <input type="date" name="proposed_date" class="form-control @error('proposed_date') is-invalid @enderror" required min="{{ now()->format('Y-m-d') }}">
                        @error('proposed_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouvelle heure</label>
                        <input type="time" name="proposed_time" class="form-control @error('proposed_time') is-invalid @enderror" required>
                        @error('proposed_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message pour le client</label>
                        <textarea name="proposed_message" rows="3" class="form-control @error('proposed_message') is-invalid @enderror" placeholder="Le créneau initial n'est malheureusement pas disponible..."></textarea>
                        @error('proposed_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Envoyer la proposition</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

{{-- Modal : Annuler / Refuser --}}
@can('update', $inquiry)
@if($inquiry->canBeCancelled() && $canManage)
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.cancel', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Annuler / Refuser la demande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Motif</label>
                        <textarea name="cancellation_reason" rows="3" class="form-control @error('cancellation_reason') is-invalid @enderror" required placeholder="Créneau indisponible..."></textarea>
                        @error('cancellation_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Retour</button>
                    <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan
{{-- Modal : Répondre par email --}}
@can('update', $inquiry)
@if($inquiry->canBeCommunicated() && $canManage)
<div class="modal fade" id="respondEmailModal" tabindex="-1" aria-labelledby="respondEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('inquiries.respondEmail', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="respondEmailModalLabel">Répondre par email à {{ $inquiry->client?->full_name ?? 'le client' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Destinataire</label>
                        <input type="text" class="form-control" value="{{ $inquiry->client?->email ?? '—' }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Objet</label>
                        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" required value="Re: {{ $inquiry->subject ?? 'Votre demande' }}">
                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" rows="6" class="form-control @error('message') is-invalid @enderror" required placeholder="Bonjour, merci pour votre demande..."></textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

{{-- Modal : Appeler --}}
@can('update', $inquiry)
@if($inquiry->canBeCommunicated() && $canManage)
<div class="modal fade" id="callModal" tabindex="-1" aria-labelledby="callModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('inquiries.call', $inquiry) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="callModalLabel">Appeler {{ $inquiry->client?->full_name ?? 'le client' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Numéro</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="{{ $inquiry->client?->phone ?? '—' }}" disabled>
                            @if($inquiry->client?->phone)
                                <a href="tel:{{ $inquiry->client->phone }}" class="btn btn-outline-primary">
                                    <i class="ri-phone-line"></i>Appeler
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes de l'appel</label>
                        <textarea name="notes" rows="3" class="form-control" placeholder="Résumé de l'échange..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-info text-white">Enregistrer l'appel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endcan

@endsection

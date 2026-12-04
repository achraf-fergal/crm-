<div class="notes-section mt-4">
    <h5 class="mb-3">
        <i class="ri-sticky-note-line me-2"></i>Notes internes
    </h5>

    @can('notes.create')
    <form action="{{ route('notes.store') }}" method="POST" class="mb-4">
        @csrf
        <input type="hidden" name="noteable_type" value="{{ $type }}">
        <input type="hidden" name="noteable_id" value="{{ $noteable->id }}">

        <div class="mb-2">
            <textarea
                name="content"
                rows="3"
                class="form-control"
                placeholder="Ajouter une note interne..."
                required
                maxlength="5000"
            ></textarea>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ri-add-line me-1"></i>Ajouter une note
            </button>
        </div>
    </form>
    @endcan

    <div class="notes-list">
        @forelse($noteable->internalNotes as $note)
            <div class="note-item mb-3 p-3 rounded" style="background:var(--surface-hover,#F1F5F9); border:1px solid var(--border,#E2E8F0);">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <span class="fw-semibold">{{ $note->user->name }}</span>
                        <span class="text-muted small ms-2">{{ $note->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    @can('notes.delete')
                    <form action="{{ route('notes.destroy', $note) }}" method="POST" onsubmit="return confirm('Supprimer cette note ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link text-danger p-0" title="Supprimer">
                            <i class="ri-delete-bin-line"></i>
                        </button>
                    </form>
                    @endcan
                </div>

                <div class="note-content" style="white-space:pre-wrap;">{{ $note->content }}</div>
            </div>
        @empty
            <p class="text-muted small">Aucune note interne pour le moment.</p>
        @endforelse
    </div>
</div>

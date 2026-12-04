<h5 class="mb-1 text-danger">Supprimer le compte</h5>
<p class="text-muted small mb-4">
    Une fois votre compte supprimé, toutes ses données seront définitivement effacées.
    Téléchargez ce que vous souhaitez conserver avant de continuer.
</p>

<button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#confirmUserDeletion">
    Supprimer le compte
</button>

<div class="modal fade" id="confirmUserDeletion" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <form method="post" action="{{ route('profile.destroy') }}">
                @csrf
                @method('delete')

                <div class="modal-header">
                    <h5 class="modal-title">Êtes-vous sûr de vouloir supprimer votre compte ?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <p class="text-muted small">
                        Cette action est irréversible. Entrez votre mot de passe pour confirmer.
                    </p>

                    <input id="password" name="password" type="password"
                           class="form-control @error('password', 'userDeletion') is-invalid @enderror"
                           placeholder="Mot de passe">
                    @error('password', 'userDeletion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer le compte</button>
                </div>

            </form>

        </div>
    </div>
</div>

@if ($errors->userDeletion->isNotEmpty())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('confirmUserDeletion')).show();
        });
    </script>
@endif
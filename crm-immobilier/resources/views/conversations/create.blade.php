@extends('layouts.admin-pro')
@section('page-eyebrow', 'Communication')
@section('page-title', 'Nouvelle conversation')
@section('content')

<style>
    .conversation-form-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .conversation-form-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .conversation-form-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .conversation-form-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .conversation-form-page .card-body{ padding:28px; }
    .conversation-form-page label.form-label{
        font-size:.82rem; font-weight:600; color:var(--text-muted);
        text-transform:uppercase; letter-spacing:.03em;
    }
    .conversation-form-page .form-control,
    .conversation-form-page .form-select{
        border:1px solid var(--line); border-radius:10px; padding:10px 14px;
        font-size:.9rem; background:var(--porcelain); color:var(--text);
    }
    .conversation-form-page .form-control:focus,
    .conversation-form-page .form-select:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15); background:#fff;
    }
    .conversation-form-page .is-invalid{ border-color:var(--clay)!important; }
    .conversation-form-page .invalid-feedback{ color:var(--clay); font-size:.8rem; }
    .conversation-form-page .btn-add{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 22px; font-size:.88rem;
    }
    .conversation-form-page .btn-add:hover{ background:var(--gold-light); color:var(--emerald); }
    .conversation-form-page .btn-secondary{
        border:1px solid var(--line); border-radius:999px; color:var(--text-muted);
        font-size:.87rem; padding:10px 20px; background:#fff; font-weight:600;
    }
    .conversation-form-page .btn-secondary:hover{ border-color:var(--emerald); color:var(--emerald); }
</style>

<div class="container-fluid conversation-form-page">

    <div class="mb-3">
        <a href="{{ route('conversations.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la messagerie
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('conversations.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Sujet</label>
                        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror"
                               value="{{ old('subject') }}" placeholder="Ex : Dossier Atlas">
                        @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Destinataires <span class="text-danger">*</span></label>
                        <select name="participants[]" multiple class="form-select @error('participants') is-invalid @enderror" style="height:120px;">
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ in_array($user->id, old('participants', [])) ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('participants')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Maintenez Ctrl pour sélectionner plusieurs destinataires.</small>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea name="body" rows="6" class="form-control @error('body') is-invalid @enderror"
                                  placeholder="Votre message...">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('conversations.index') }}" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-add">
                        <i class="bi bi-send"></i> Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@endsection

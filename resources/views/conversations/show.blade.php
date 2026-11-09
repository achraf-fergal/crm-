@extends('layouts.admin-pro')
@section('page-eyebrow', 'Communication')
@section('page-title', 'Conversation')
@section('content')

<style>
    .conversation-show-page{
        --emerald:#1F4739; --emerald-2:#2A5C4A; --porcelain:#F6F6F3;
        --card:#FFFFFF; --gold:#C9A227; --gold-light:#E4C766; --clay:#B5533C;
        --text:#1C2420; --text-muted:#6B756E; --line:#E4E4DE;
    }
    .conversation-show-page .btn-back{
        display:inline-flex; align-items:center; gap:6px; color:var(--text-muted);
        font-size:.85rem; font-weight:600; text-decoration:none; padding:6px 2px;
        border-bottom:1px solid transparent;
    }
    .conversation-show-page .btn-back:hover{ color:var(--emerald); border-bottom-color:var(--gold); }
    .conversation-show-page .card{
        border:1px solid var(--line); border-radius:14px;
        border-left:3px solid var(--gold); overflow:hidden;
    }
    .conversation-show-page .card-header{
        background:var(--porcelain); border-bottom:1px solid var(--line);
        padding:16px 24px; font-weight:700; color:var(--emerald);
    }
    .conversation-show-page .messages-area{
        padding:24px; max-height:600px; overflow-y:auto; background:var(--porcelain);
    }
    .conversation-show-page .message{
        display:flex; gap:12px; margin-bottom:20px;
    }
    .conversation-show-page .message.own{
        flex-direction:row-reverse;
    }
    .conversation-show-page .message-avatar{
        width:38px; height:38px; border-radius:50%; background:var(--emerald);
        color:#fff; display:flex; align-items:center; justify-content:center;
        font-weight:700; font-size:.85rem; flex-shrink:0;
    }
    .conversation-show-page .message-avatar.own{
        background:var(--gold); color:var(--emerald);
    }
    .conversation-show-page .message-bubble{
        background:#fff; border:1px solid var(--line); border-radius:14px;
        padding:14px 18px; max-width:70%;
    }
    .conversation-show-page .message.own .message-bubble{
        background:var(--emerald); color:#fff; border-color:var(--emerald);
    }
    .conversation-show-page .message-meta{
        font-size:.75rem; color:var(--text-muted); margin-top:6px;
    }
    .conversation-show-page .message.own .message-meta{
        color:rgba(255,255,255,.8);
    }
    .conversation-show-page .reply-area{
        padding:20px 24px; background:#fff; border-top:1px solid var(--line);
    }
    .conversation-show-page .reply-area textarea{
        border:1px solid var(--line); border-radius:12px; resize:none;
    }
    .conversation-show-page .reply-area textarea:focus{
        border-color:var(--gold); box-shadow:0 0 0 3px rgba(201,162,39,.15);
    }
    .conversation-show-page .btn-send{
        background:var(--gold); border:none; color:var(--emerald); font-weight:700;
        border-radius:999px; padding:10px 24px;
    }
    .conversation-show-page .btn-send:hover{ background:var(--gold-light); }
</style>

<div class="container-fluid conversation-show-page">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('conversations.index') }}" class="btn-back">
            <i class="bi bi-arrow-left"></i> Retour à la messagerie
        </a>
        @can('messages.delete')
            <form action="{{ route('conversations.destroy', $conversation) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette conversation ?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="bi bi-trash"></i> Supprimer
                </button>
            </form>
        @endcan
    </div>

    <div class="card">
        <div class="card-header">
            {{ $conversation->subject ?: 'Sans sujet' }}
            <small class="d-block text-muted fw-normal mt-1">
                Participants : {{ $conversation->users->pluck('name')->implode(', ') }}
            </small>
        </div>

        <div class="messages-area">
            @foreach($messages as $message)
                @php $isOwn = $message->sender_id === auth()->id(); @endphp
                <div class="message {{ $isOwn ? 'own' : '' }}">
                    <div class="message-avatar {{ $isOwn ? 'own' : '' }}">
                        {{ strtoupper(substr($message->sender->name, 0, 1)) }}
                    </div>
                    <div class="message-bubble">
                        <div>{{ $message->body }}</div>
                        <div class="message-meta">
                            {{ $message->sender->name }} &bull; {{ $message->created_at->format('d/m/Y H:i') }}
                            @if($isOwn)
                                &bull; {{ $message->isRead() ? 'Lu' : 'Non lu' }}
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @can('messages.create')
            <div class="reply-area">
                <form action="{{ route('conversations.reply', $conversation) }}" method="POST">
                    @csrf
                    <div class="input-group">
                        <textarea name="body" rows="2" class="form-control" placeholder="Écrire un message..." required></textarea>
                        <button type="submit" class="btn btn-send">
                            <i class="bi bi-send"></i> Envoyer
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    </div>

    <div class="mt-3">
        {{ $messages->links() }}
    </div>

</div>

@endsection

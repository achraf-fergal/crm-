@php
    $chatbotHistory = session('public_chatbot.history', []);
    $chatbotLastActivity = session('public_chatbot.last_activity_at');
    $chatbotTtlSeconds = max(1, (int) config('chatbot.session.ttl_minutes', 30)) * 60;
    $chatbotHistoryIsFresh = is_numeric($chatbotLastActivity)
        && now()->timestamp - (int) $chatbotLastActivity <= $chatbotTtlSeconds;
    $chatbotHistory = is_array($chatbotHistory) && $chatbotHistoryIsFresh
        ? collect(array_slice($chatbotHistory, -12))
            ->filter(fn ($item) => is_array($item)
                && in_array($item['role'] ?? null, ['user', 'assistant'], true)
                && is_string($item['content'] ?? null)
                && trim($item['content']) !== '')
            ->map(fn ($item) => [
                'role' => $item['role'],
                'content' => mb_substr(trim($item['content']), 0, 4000),
            ])
            ->values()
            ->all()
        : [];
@endphp

<div
    id="public-chatbot"
    class="public-chatbot"
    data-message-url="{{ route('public.chatbot.message') }}"
    data-reset-url="{{ route('public.chatbot.reset') }}"
>
    <button
        class="public-chatbot__toggle"
        type="button"
        aria-label="Ouvrir l’assistant immobilier"
        aria-controls="public-chatbot-panel"
        aria-expanded="false"
    >
        <span class="public-chatbot__toggle-icon" aria-hidden="true">✦</span>
        <span class="public-chatbot__toggle-label">Besoin d’aide ?</span>
    </button>

    <section
        id="public-chatbot-panel"
        class="public-chatbot__panel"
        role="dialog"
        aria-modal="false"
        aria-labelledby="public-chatbot-title"
        hidden
    >
        <header class="public-chatbot__header">
            <div class="public-chatbot__identity">
                <span class="public-chatbot__avatar" aria-hidden="true">✦</span>
                <div>
                    <h2 id="public-chatbot-title">Assistant immobilier</h2>
                    <p>À votre écoute</p>
                </div>
            </div>
            <div class="public-chatbot__header-actions">
                <button class="public-chatbot__reset" type="button" aria-label="Réinitialiser la conversation" title="Nouvelle conversation">
                    Nouvelle conversation
                </button>
                <button class="public-chatbot__close" type="button" aria-label="Fermer l’assistant">×</button>
            </div>
        </header>

        <div class="public-chatbot__transcript" role="log" aria-live="polite" aria-relevant="additions text" tabindex="0">
            @if($chatbotHistory === [])
                <div class="public-chatbot__message public-chatbot__message--assistant">
                    <p dir="auto">Bonjour ! Je suis votre assistant immobilier. Je peux vous aider à trouver les biens disponibles et à découvrir nos projets.</p>
                </div>
            @endif
        </div>

        <p class="public-chatbot__status" aria-live="polite" hidden></p>

        <form class="public-chatbot__form">
            <label class="visually-hidden" for="public-chatbot-input">Votre message</label>
            <input
                id="public-chatbot-input"
                name="message"
                type="text"
                dir="auto"
                maxlength="2000"
                autocomplete="off"
                placeholder="Écrivez votre message…"
                required
            >
            <button class="public-chatbot__send" type="submit" aria-label="Envoyer le message">
                <span aria-hidden="true">↑</span>
            </button>
        </form>
        <p class="public-chatbot__hint">Les réponses s’appuient sur les informations publiques de l’agence.</p>
    </section>
</div>

<script>
    window.publicChatbotInitialHistory = {{ \Illuminate\Support\Js::from($chatbotHistory) }};
</script>

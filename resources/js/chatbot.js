const chatbot = document.querySelector('#public-chatbot');

if (chatbot) {
    const toggleButton = chatbot.querySelector('.public-chatbot__toggle');
    const panel = chatbot.querySelector('#public-chatbot-panel');
    const closeButton = chatbot.querySelector('.public-chatbot__close');
    const resetButton = chatbot.querySelector('.public-chatbot__reset');
    const transcript = chatbot.querySelector('.public-chatbot__transcript');
    const status = chatbot.querySelector('.public-chatbot__status');
    const form = chatbot.querySelector('.public-chatbot__form');
    const input = chatbot.querySelector('#public-chatbot-input');
    const sendButton = chatbot.querySelector('.public-chatbot__send');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const welcomeMessage = 'Bonjour ! Je suis votre assistant immobilier. Je peux vous aider à trouver les biens disponibles et à découvrir nos projets.';
    let isBusy = false;

    function scrollToLatest() {
        transcript.scrollTop = transcript.scrollHeight;
    }

    function appendAssistantInline(parent, text) {
        const pattern = /\*\*(.+?)\*\*|\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)|(https?:\/\/[^\s<]+)/g;
        let cursor = 0;

        for (const match of text.matchAll(pattern)) {
            const start = match.index ?? 0;
            parent.append(document.createTextNode(text.slice(cursor, start)));

            if (match[1] !== undefined) {
                const strong = document.createElement('strong');
                strong.textContent = match[1];
                parent.append(strong);
            } else {
                const rawUrl = match[3] ?? match[4];
                const punctuation = rawUrl.match(/[.,!?;:]+$/)?.[0] ?? '';
                const url = rawUrl.slice(0, rawUrl.length - punctuation.length);
                const link = document.createElement('a');
                link.href = url;
                link.textContent = match[2] ?? url;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                parent.append(link, document.createTextNode(punctuation));
            }

            cursor = start + match[0].length;
        }

        parent.append(document.createTextNode(text.slice(cursor)));
    }

    function renderAssistantContent(container, content) {
        content.split(/\r?\n/).forEach((line) => {
            if (!line.trim()) return;

            const heading = line.match(/^\s{0,3}#{1,3}\s+(.+)$/);
            const block = document.createElement(heading ? 'h3' : 'p');
            block.setAttribute('dir', 'auto');
            appendAssistantInline(block, heading ? heading[1] : line);
            container.append(block);
        });
    }

    function addMessage(role, content) {
        const message = document.createElement('div');
        message.className = `public-chatbot__message public-chatbot__message--${role}`;

        if (role === 'assistant') {
            renderAssistantContent(message, content);
        } else {
            const paragraph = document.createElement('p');
            paragraph.setAttribute('dir', 'auto');
            paragraph.textContent = content;
            message.append(paragraph);
        }
        transcript.append(message);
        scrollToLatest();
    }

    function restoreHistory(history) {
        if (!Array.isArray(history)) return;

        history.slice(-12).forEach((item) => {
            if (!item || !['user', 'assistant'].includes(item.role) || typeof item.content !== 'string') return;
            const content = item.content.trim().slice(0, 4000);
            if (content) addMessage(item.role, content);
        });
    }

    function setOpen(open) {
        panel.hidden = !open;
        toggleButton.setAttribute('aria-expanded', String(open));

        if (open) {
            input.focus();
            scrollToLatest();
        } else {
            toggleButton.focus();
        }
    }

    function setBusy(busy, statusMessage = '') {
        isBusy = busy;
        input.disabled = busy;
        sendButton.disabled = busy;
        resetButton.disabled = busy;
        closeButton.disabled = busy;
        toggleButton.disabled = busy;
        status.hidden = !busy;
        status.textContent = busy ? statusMessage : '';
        chatbot.setAttribute('aria-busy', String(busy));
    }

    async function readJson(response) {
        try {
            return await response.json();
        } catch {
            return null;
        }
    }

    function errorFor(response, payload) {
        if (response.status === 419) {
            return 'Votre session a expiré. Actualisez la page pour continuer.';
        }

        if (response.status === 422) {
            return typeof payload?.message === 'string' && payload.message.trim()
                ? payload.message
                : 'Votre message est invalide. Veuillez le vérifier.';
        }

        if (response.status === 429) {
            return 'Vous avez envoyé plusieurs messages récemment. Veuillez patienter un instant.';
        }

        if (response.status === 503) {
            return typeof payload?.message === 'string' && payload.message.trim()
                ? payload.message
                : 'Le service est temporairement indisponible. Veuillez réessayer.';
        }

        if (response.ok && payload?.success === true) {
            return 'La réponse reçue est vide. Veuillez reformuler votre question.';
        }

        return typeof payload?.message === 'string' && payload.message.trim()
            ? payload.message
            : 'Une erreur est survenue. Veuillez réessayer.';
    }

    async function sendMessage(message) {
        if (isBusy) return;

        setBusy(true, 'Votre réponse arrive…');

        try {
            const response = await fetch(chatbot.dataset.messageUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ message }),
            });
            const payload = await readJson(response);

            if (!response.ok || payload?.success !== true || typeof payload.message !== 'string' || !payload.message.trim()) {
                addMessage('assistant', errorFor(response, payload));
                return;
            }

            addMessage('assistant', payload.message);
        } catch {
            addMessage('assistant', 'Impossible de joindre le service. Vérifiez votre connexion puis réessayez.');
        } finally {
            setBusy(false);
            input.focus();
        }
    }

    async function resetConversation() {
        if (isBusy) return;

        setBusy(true, 'Réinitialisation de la conversation…');

        try {
            const response = await fetch(chatbot.dataset.resetUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({}),
            });
            const payload = await readJson(response);

            if (!response.ok || payload?.success !== true) {
                addMessage('assistant', errorFor(response, payload));
                return;
            }

            transcript.replaceChildren();
            addMessage('assistant', welcomeMessage);
            input.value = '';
            input.focus();
        } catch {
            addMessage('assistant', 'Impossible de réinitialiser la conversation. Vérifiez votre connexion puis réessayez.');
        } finally {
            setBusy(false);
        }
    }

    toggleButton.addEventListener('click', () => setOpen(panel.hidden));
    closeButton.addEventListener('click', () => setOpen(false));
    resetButton.addEventListener('click', resetConversation);
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || isBusy) return;

        addMessage('user', message);
        input.value = '';
        sendMessage(message);
    });

    restoreHistory(window.publicChatbotInitialHistory);
}

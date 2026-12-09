<?php

namespace Tests\Feature\Chatbot;

use Tests\TestCase;

class PublicChatbotWidgetTest extends TestCase
{
    public function test_widget_is_included_once_in_public_layout_and_not_in_private_layouts(): void
    {
        $publicLayout = file_get_contents(resource_path('views/public/layouts/app.blade.php'));

        $this->assertSame(1, substr_count($publicLayout, "@include('public.components.chatbot-widget')"));
        $this->assertStringNotContainsString('chatbot-widget', file_get_contents(resource_path('views/layouts/app.blade.php')));
        $this->assertStringNotContainsString('chatbot-widget', file_get_contents(resource_path('views/layouts/admin-pro.blade.php')));
    }

    public function test_widget_restores_only_fresh_valid_session_messages_using_safe_serialization(): void
    {
        session([
            'public_chatbot.last_activity_at' => now()->timestamp,
            'public_chatbot.history' => [
                ['role' => 'user', 'content' => '<img src=x onerror=alert(1)>'],
                ['role' => 'tool', 'content' => 'Do not restore this'],
                ['role' => 'assistant', 'content' => ['bad' => 'type']],
            ],
        ]);

        $html = view('public.components.chatbot-widget')->render();

        $this->assertStringContainsString('window.publicChatbotInitialHistory', $html);
        $this->assertStringContainsString('/chatbot/message', $html);
        $this->assertStringNotContainsString(
            'Bonjour ! Je suis votre assistant immobilier. Je peux vous aider à trouver les biens disponibles et à découvrir nos projets.',
            $html,
        );
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('Do not restore this', $html);
        $this->assertStringNotContainsString('bad', $html);
    }

    public function test_expired_history_is_not_restored_and_the_welcome_message_is_shown(): void
    {
        session([
            'public_chatbot.last_activity_at' => now()->subMinutes(31)->timestamp,
            'public_chatbot.history' => [['role' => 'user', 'content' => 'Historique expiré.']],
        ]);

        $html = view('public.components.chatbot-widget')->render();

        $this->assertStringNotContainsString('Historique expiré.', $html);
        $this->assertStringContainsString(
            'Bonjour ! Je suis votre assistant immobilier. Je peux vous aider à trouver les biens disponibles et à découvrir nos projets.',
            $html,
        );
    }

    public function test_public_javascript_uses_csrf_fetch_and_safe_text_rendering(): void
    {
        $script = file_get_contents(resource_path('js/chatbot.js'));
        $entry = file_get_contents(resource_path('js/public.js'));

        $this->assertSame(1, substr_count($entry, "import './chatbot';"));
        $this->assertStringContainsString("'X-CSRF-TOKEN': csrfToken", $script);
        $this->assertStringContainsString('fetch(chatbot.dataset.messageUrl', $script);
        $this->assertStringContainsString('response.status === 422', $script);
        $this->assertStringContainsString('response.status === 429', $script);
        $this->assertStringContainsString('response.status === 503', $script);
        $this->assertStringContainsString('response.status === 419', $script);
        $this->assertStringContainsString('function setBusy(busy, statusMessage = \'\')', $script);
        $this->assertStringContainsString('Réinitialisation de la conversation…', $script);
        $this->assertStringContainsString('paragraph.textContent = content', $script);
        $this->assertStringContainsString('function renderAssistantContent(container, content)', $script);
        $this->assertStringContainsString("document.createElement(heading ? 'h3' : 'p')", $script);
        $this->assertStringContainsString("link.rel = 'noopener noreferrer'", $script);
        $this->assertStringContainsString("paragraph.setAttribute('dir', 'auto')", $script);
        $this->assertStringNotContainsString('.innerHTML', $script);

        $widget = file_get_contents(resource_path('views/public/components/chatbot-widget.blade.php'));
        $styles = file_get_contents(resource_path('css/public.css'));
        $this->assertStringContainsString('<p dir="auto">', $widget);
        $this->assertStringContainsString('id="public-chatbot-input"', $widget);
        $this->assertMatchesRegularExpression('/id="public-chatbot-input"[\s\S]*?dir="auto"/', $widget);
        $this->assertStringContainsString('text-align: start;', $styles);
    }
}

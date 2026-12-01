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
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('Do not restore this', $html);
        $this->assertStringNotContainsString('bad', $html);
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
        $this->assertStringContainsString('setLoading(true)', $script);
        $this->assertStringContainsString('paragraph.textContent = content', $script);
        $this->assertStringNotContainsString('.innerHTML', $script);
    }
}

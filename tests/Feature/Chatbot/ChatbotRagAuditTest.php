<?php

namespace Tests\Feature\Chatbot;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotRagAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_refuses_a_non_postgresql_administrative_connection(): void
    {
        config(['chatbot-rag.connection' => 'sqlite']);

        $this->artisan('chatbot:rag:audit')
            ->assertFailed()
            ->expectsOutputToContain('requires the administrative PostgreSQL connection');
    }
}

<?php

namespace App\Models\Rag;

use Illuminate\Database\Eloquent\Model;

abstract class RagModel extends Model
{
    public function getConnectionName(): ?string
    {
        return config('chatbot-rag.connection', 'pgsql_rag');
    }
}

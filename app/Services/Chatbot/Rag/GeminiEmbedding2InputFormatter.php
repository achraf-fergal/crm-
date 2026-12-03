<?php

namespace App\Services\Chatbot\Rag;

use InvalidArgumentException;

final class GeminiEmbedding2InputFormatter
{
    public const INPUT_FORMAT_VERSION = 'gemini-embedding-2-text-v1';

    public const QUERY_FORMAT_VERSION = 'gemini-embedding-2-query-v1';

    public const DOCUMENT_FORMAT_VERSION = 'gemini-embedding-2-document-v1';

    public function formatQuery(string $query, string $version = self::QUERY_FORMAT_VERSION): string
    {
        if ($version !== self::QUERY_FORMAT_VERSION) {
            throw new InvalidArgumentException('Unsupported Gemini Embedding 2 query format version.');
        }

        return 'task: search result | query: '.$query;
    }

    public function formatDocument(
        ?string $title,
        string $content,
        string $version = self::DOCUMENT_FORMAT_VERSION,
    ): string {
        if ($version !== self::DOCUMENT_FORMAT_VERSION) {
            throw new InvalidArgumentException('Unsupported Gemini Embedding 2 document format version.');
        }

        $documentTitle = is_string($title) && trim($title) !== '' ? trim($title) : 'none';

        return 'title: '.$documentTitle.' | text: '.$content;
    }
}

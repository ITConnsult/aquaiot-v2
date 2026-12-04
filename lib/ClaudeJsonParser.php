<?php
declare(strict_types=1);

/**
 * Extrai o texto da primeira mensagem de conteúdo da resposta JSON da API Anthropic.
 */
function aquaiot_claude_first_content_text(string $httpBody): string
{
    $data = json_decode($httpBody, true);
    if (!is_array($data)) {
        return '';
    }

    return (string) ($data['content'][0]['text'] ?? '');
}

/**
 * Tenta interpretar o texto do assistente como JSON (com fallback por regex).
 *
 * @return array<string,mixed>|null
 */
function aquaiot_claude_json_from_assistant_text(string $text): ?array
{
    $text = trim($text);
    if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $text, $m)) {
        $json = json_decode($m[1], true);
        if (is_array($json)) {
            return $json;
        }
    }
    $json = json_decode($text, true);
    if (is_array($json)) {
        return $json;
    }
    if (preg_match('/\{.*\}/s', $text, $m)) {
        $json = json_decode($m[0], true);
        if (is_array($json)) {
            return $json;
        }
    }

    return null;
}

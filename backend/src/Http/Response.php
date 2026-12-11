<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly array $body = [],
        public readonly array $headers = [],
        public readonly ?string $rawBody = null,
    ) {
    }

    public static function json(array $body, int $status = 200, array $headers = []): self
    {
        $padrao = ['Content-Type' => 'application/json; charset=utf-8'];

        return new self($status, $body, $padrao + $headers);
    }

    public static function texto(string $conteudo, string $contentType, array $headers = []): self
    {
        return new self(200, [], ['Content-Type' => $contentType] + $headers, $conteudo);
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    public function withHeaders(array $headers): self
    {
        return new self($this->status, $this->body, $this->headers + $headers, $this->rawBody);
    }
}

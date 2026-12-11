<?php

declare(strict_types=1);

namespace App\Http;

use App\Exception\HttpException;
use JsonException;

final class Request
{
    private function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $headers,
        private readonly string $rawBody,
        private readonly array $query = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $query = [];
        parse_str((string) (parse_url($uri, PHP_URL_QUERY) ?? ''), $query);

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path === '/' ? $path : rtrim($path, '/'),
            self::headersFromServer($_SERVER),
            (string) file_get_contents('php://input'),
            $query,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(): array
    {
        return $this->query;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function json(): array
    {
        $this->exigirJson();

        if (trim($this->rawBody) === '') {
            return [];
        }

        try {
            $decoded = json_decode($this->rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new HttpException(400, 'invalid_json', 'O corpo da requisição não é um JSON válido.');
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function exigirJson(): void
    {
        $tipo = $this->headers['content-type'] ?? '';

        if (stripos($tipo, 'application/json') === false) {
            throw new HttpException(
                415,
                'unsupported_media_type',
                'Envie o corpo com Content-Type: application/json.',
            );
        }
    }

    private static function headersFromServer(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!str_starts_with($key, 'HTTP_')) {
                continue;
            }

            $name = strtolower(str_replace('_', '-', substr($key, 5)));
            $headers[$name] = (string) $value;
        }

        if (isset($server['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $server['CONTENT_TYPE'];
        }

        return $headers;
    }
}

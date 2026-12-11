<?php

declare(strict_types=1);

namespace App\Http;

final class Cors
{
    public function __construct(private readonly array $allowedOrigins)
    {
    }

    public function headersFor(Request $request): array
    {
        $headers = ['Vary' => 'Origin'];
        $origin = $request->header('origin');

        if ($origin === null || $origin === '' || !in_array($origin, $this->allowedOrigins, true)) {
            return $headers;
        }

        return $headers + [
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type',
            'Access-Control-Max-Age' => '600',
        ];
    }
}

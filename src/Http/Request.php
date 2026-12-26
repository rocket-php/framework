<?php

declare(strict_types=1);

namespace Rocket\Http;

use JsonException;

final readonly class Request
{
    /**
     * @param array<array-key, mixed> $query
     * @param array<string, string>   $headers lower-cased names
     * @param array<array-key, mixed> $form
     * @param array<array-key, mixed> $cookies
     * @param array<array-key, mixed> $files
     * @param array<string, mixed>    $attributes
     */
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $headers = [],
        public string $content = '',
        public array $form = [],
        public array $cookies = [],
        public array $files = [],
        public array $attributes = [],
        public string $ip = '',
    ) {}

    /**
     * @param array<string, string>        $headers
     * @param array<array-key, mixed>|null $json
     */
    public static function create(
        string $method,
        string $uri,
        array $headers = [],
        ?array $json = null,
        string $content = '',
        string $ip = '127.0.0.1',
    ): self {
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $query);
        $headers = array_change_key_case($headers);

        if ($json !== null) {
            $headers['content-type'] = 'application/json';
            $content = json_encode($json, JSON_THROW_ON_ERROR);
        }

        return new self(strtoupper($method), self::pathOf($uri), $query, $headers, $content, ip: $ip);
    }

    public static function fromGlobals(): self
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            if (str_starts_with((string) $key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = $value;
            } elseif ($key === 'CONTENT_TYPE' || $key === 'CONTENT_LENGTH') {
                $headers[strtolower(str_replace('_', '-', $key))] = $value;
            }
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        return new self(
            strtoupper(is_string($method) ? $method : 'GET'),
            self::pathOf(is_string($uri) ? $uri : '/'),
            $_GET,
            $headers,
            (string) file_get_contents('php://input'),
            $_POST,
            $_COOKIE,
            $_FILES,
            ip: is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '',
        );
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function bearerToken(): ?string
    {
        return preg_match('/^Bearer\s+(\S+)$/i', $this->header('authorization') ?? '', $match) ? $match[1] : null;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function body(): array
    {
        if (!$this->isJson()) {
            return $this->form;
        }

        if (trim($this->content) === '') {
            return [];
        }

        try {
            $decoded = json_decode($this->content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new HttpException(400, 'Malformed JSON body.');
        }

        return is_array($decoded) ? $decoded : throw new HttpException(400, 'JSON body must be an object or array.');
    }

    public function attribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        return new self(
            $this->method,
            $this->path,
            $this->query,
            $this->headers,
            $this->content,
            $this->form,
            $this->cookies,
            $this->files,
            [...$this->attributes, $name => $value],
            $this->ip,
        );
    }

    private function isJson(): bool
    {
        $type = strtolower(trim(explode(';', $this->header('content-type') ?? '')[0]));

        return $type === 'application/json' || str_ends_with($type, '+json');
    }

    private static function pathOf(string $uri): string
    {
        $path = explode('?', explode('#', $uri)[0])[0];

        return '/' . trim($path, '/');
    }
}

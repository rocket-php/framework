<?php

declare(strict_types=1);

namespace Rocket\Http;

use InvalidArgumentException;

final readonly class Response
{
    /**
     * @param array<string, string> $headers
     * @param list<Cookie>          $cookies
     */
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = [],
        public array $cookies = [],
    ) {
        foreach ($headers as $name => $value) {
            if (preg_match('/[\r\n\0]/', $name . $value) === 1) {
                throw new InvalidArgumentException("Header {$name} contains a line break.");
            }
        }
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return new self($body, $status, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function text(string $text, int $status = 200): self
    {
        return new self($text, $status, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function noContent(): self
    {
        return new self(status: 204);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self(status: $status, headers: ['Location' => $location]);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->body, $this->status, [...$this->headers, $name => $value], $this->cookies);
    }

    public function withCookie(Cookie $cookie): self
    {
        return new self($this->body, $this->status, $this->headers, [...$this->cookies, $cookie]);
    }

    public function withStatus(int $status): self
    {
        return new self($this->body, $status, $this->headers, $this->cookies);
    }

    public function withoutBody(): self
    {
        return new self('', $this->status, $this->headers, $this->cookies);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);

            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }

            foreach ($this->cookies as $cookie) {
                setcookie($cookie->name, $cookie->value, $cookie->options());
            }
        }

        echo $this->body;
    }
}

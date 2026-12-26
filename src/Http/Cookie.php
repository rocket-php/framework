<?php

declare(strict_types=1);

namespace Rocket\Http;

final readonly class Cookie
{
    /**
     * @param int|null             $maxAge   lifetime in seconds; null lasts for the browser session
     * @param 'Lax'|'Strict'|'None' $sameSite
     */
    public function __construct(
        public string $name,
        public string $value,
        public ?int $maxAge = null,
        public string $path = '/',
        public string $domain = '',
        public bool $secure = true,
        public bool $httpOnly = true,
        public string $sameSite = 'Lax',
    ) {}

    /**
     * @return array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite: 'Lax'|'Strict'|'None'}
     */
    public function options(): array
    {
        return [
            'expires' => $this->maxAge === null ? 0 : time() + $this->maxAge,
            'path' => $this->path,
            'domain' => $this->domain,
            'secure' => $this->secure,
            'httponly' => $this->httpOnly,
            'samesite' => $this->sameSite,
        ];
    }
}

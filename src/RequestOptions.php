<?php

namespace Gifty\Client;

use InvalidArgumentException;

/**
 * Options that apply to a single API request, without affecting the client
 * or any other request.
 * @package Gifty\Client
 */
final class RequestOptions
{
    public const IDEMPOTENCY_KEY_HEADER = 'X-Gifty-Idempotency-Key';

    private const IDEMPOTENCY_KEY_PATTERN = '/^[A-Za-z0-9_-]{1,128}$/D';
    private const HEADER_NAME_PATTERN = '/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/D';
    private const RESERVED_HEADERS = ['authorization', 'content-type'];

    /**
     * @param string|null $idempotencyKey Unique key of the operation. Store it before
     * performing the request, so the same key can be used when retrying.
     * @param array<string, string> $headers Additional headers. These take precedence
     * over the 'api_headers' of the client.
     * @throws InvalidArgumentException
     */
    public function __construct(
        public readonly ?string $idempotencyKey = null,
        public readonly array $headers = []
    ) {
        if ($idempotencyKey !== null && preg_match(self::IDEMPOTENCY_KEY_PATTERN, $idempotencyKey) !== 1) {
            throw new InvalidArgumentException(
                'The idempotency key must be between 1 and 128 characters and can only contain letters, '
                . 'digits, hyphens and underscores.'
            );
        }

        foreach ($headers as $name => $value) {
            $this->validateHeader((string)$name, $value);
        }
    }

    /**
     * @return array<string, string>
     */
    public function toHeaders(): array
    {
        $headers = $this->headers;

        if ($this->idempotencyKey !== null) {
            $headers[self::IDEMPOTENCY_KEY_HEADER] = $this->idempotencyKey;
        }

        return $headers;
    }

    private function validateHeader(string $name, string $value): void
    {
        if (preg_match(self::HEADER_NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException(sprintf('The header name \'%s\' is invalid.', $name));
        }

        if (preg_match('/[\r\n\0]/', $value) === 1) {
            throw new InvalidArgumentException(sprintf('The value of header \'%s\' is invalid.', $name));
        }

        if (strcasecmp($name, self::IDEMPOTENCY_KEY_HEADER) === 0) {
            throw new InvalidArgumentException(
                sprintf('Use the idempotencyKey argument instead of the \'%s\' header.', $name)
            );
        }

        if (in_array(strtolower($name), self::RESERVED_HEADERS, true)) {
            throw new InvalidArgumentException(sprintf('The header \'%s\' can\'t be set per request.', $name));
        }
    }
}

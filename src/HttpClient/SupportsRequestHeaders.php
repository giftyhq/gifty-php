<?php

namespace Gifty\Client\HttpClient;

use Gifty\Client\Exceptions\ApiException;
use Psr\Http\Message\ResponseInterface;

/**
 * Implement this interface next to GiftyHttpClientInterface to support
 * headers, such as an idempotency key, that apply to a single request.
 */
interface SupportsRequestHeaders
{
    /**
     * @param string $method
     * @param string $path
     * @param array<string, array<string, int|bool|string|null>|int|bool|string|null> $options
     * @param array<string, string> $headers Headers for this request only. These take
     * precedence over the default headers of the client.
     * @return ResponseInterface
     * @throws ApiException
     */
    public function requestWithHeaders(
        string $method,
        string $path,
        array $options,
        array $headers
    ): ResponseInterface;
}

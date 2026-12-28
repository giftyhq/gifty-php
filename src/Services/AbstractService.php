<?php

namespace Gifty\Client\Services;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\Exceptions\InvalidIdentifierException;
use Gifty\Client\HttpClient\GiftyHttpClientInterface;
use Gifty\Client\HttpClient\SupportsRequestHeaders;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\AbstractResource;
use LogicException;
use Psr\Http\Message\ResponseInterface;

abstract class AbstractService
{
    protected const API_PATH = '/';
    protected const API_PATH_PARENT = null;

    /**
     * @var GiftyHttpClientInterface
     */
    protected GiftyHttpClientInterface $httpClient;

    /**
     * @var AbstractResource|null
     */
    private ?AbstractResource $parentResource;

    /**
     * GiftCardsService constructor.
     * @param GiftyHttpClientInterface $httpClient
     * @param AbstractResource|null $parentResource
     */
    public function __construct(GiftyHttpClientInterface $httpClient, ?AbstractResource $parentResource = null)
    {
        $this->httpClient = $httpClient;
        $this->parentResource = $parentResource;
    }

    /**
     * @return class-string<AbstractResource>
     */
    abstract protected function getResourceClassPath(): string;

    /**
     * @param array<string> $arguments
     * @return string
     * @throws InvalidIdentifierException
     */
    protected function buildApiPath(array $arguments = []): string
    {
        array_unshift($arguments, $this::API_PATH);

        return $this->buildParentApiPath($arguments);
    }

    /**
     * @param array<string> $arguments
     * @return string
     * @throws InvalidIdentifierException
     */
    protected function buildParentApiPath(array $arguments = []): string
    {
        if ($this->parentResource !== null) {
            array_unshift(
                $arguments,
                $this::API_PATH_PARENT,
                $this->parentResource->getApiIdentifier()
            );
        }

        return implode('/', array_map([$this, 'encodePathSegment'], $arguments));
    }

    /**
     * Encodes a value for use as a single path segment.
     *
     * @param string $segment
     * @return string
     * @throws InvalidIdentifierException
     */
    private function encodePathSegment(string $segment): string
    {
        if (in_array($segment, ['', '.', '..'], true)) {
            throw new InvalidIdentifierException(
                sprintf('The value \'%s\' is not a valid identifier.', $segment)
            );
        }

        return rawurlencode($segment);
    }

    /**
     * @param string $method
     * @param string $path
     * @param array<string, array<string, int|bool|string|null>|int|bool|string|null> $options
     * @param RequestOptions|null $requestOptions
     * @return ResponseInterface
     * @throws ApiException
     */
    protected function sendRequest(
        string $method,
        string $path,
        array $options = [],
        ?RequestOptions $requestOptions = null
    ): ResponseInterface {
        $headers = $requestOptions?->toHeaders() ?? [];

        if ($headers === []) {
            return $this->httpClient->request($method, $path, $options);
        }

        // Never drop the headers silently: the caller may rely on the idempotency key.
        if ($this->httpClient instanceof SupportsRequestHeaders === false) {
            throw new LogicException(
                sprintf(
                    'The HTTP client %s must implement %s to use request options.',
                    get_class($this->httpClient),
                    SupportsRequestHeaders::class
                )
            );
        }

        return $this->httpClient->requestWithHeaders($method, $path, $options, $headers);
    }

    /**
     * @param ResponseInterface $response
     * @return array<bool|int|string>
     * @throws ApiException
     */
    protected function parseApiResponse(ResponseInterface $response): array
    {
        $jsonString = $response->getBody()->getContents();
        $jsonObject = json_decode($jsonString);

        if ($jsonObject === null) {
            throw new ApiException(
                sprintf('The server responded with error code %s.', $response->getStatusCode()),
                $response->getStatusCode()
            );
        }

        if (is_object($jsonObject) === false) {
            throw new ApiException(
                'The server response can\'t be parsed.',
                $response->getStatusCode()
            );
        }

        if (isset($jsonObject->errors[0])) {
            $error = $jsonObject->errors[0];

            throw new ApiException(
                $error->detail ?? $jsonObject->message ?? 'The server responded with an unknown error.',
                (int)($error->status ?? $response->getStatusCode())
            );
        }

        if (property_exists($jsonObject, 'data') === false) {
            if (isset($jsonObject->message) && is_string($jsonObject->message) && $jsonObject->message !== '') {
                throw new ApiException($jsonObject->message, $response->getStatusCode());
            }

            throw new ApiException(
                'The server response doesn\'t contain data.',
                $response->getStatusCode()
            );
        }

        return (array)$jsonObject->data;
    }
}

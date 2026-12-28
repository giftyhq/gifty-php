<?php

namespace Gifty\Client\Tests\HttpClient;

use Gifty\Client\Exceptions\ConnectionException;
use Gifty\Client\HttpClient\GiftyHttpClient;
use PHPUnit\Framework\TestCase;

/**
 * Sends requests to a local socket that never responds. Every request therefore times out,
 * after which the socket contains exactly what was sent.
 * @covers \Gifty\Client\HttpClient\GiftyHttpClient
 * @covers \Gifty\Client\Exceptions\ConnectionException
 */
final class RequestHeadersTest extends TestCase
{
    /**
     * @var resource
     */
    private $socket;

    private string $endpoint;

    protected function setUp(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertIsResource($socket);
        $this->socket = $socket;
        $this->endpoint = 'http://' . stream_socket_get_name($socket, false) . '/';
    }

    public function testRequestHeadersOnlyApplyToASingleRequest(): void
    {
        // Arrange
        $client = new GiftyHttpClient($this->endpoint, 1, 1, ['x-gifty-location' => 'lc_client']);

        // Act
        $first = $this->send($client, [
            'X-Gifty-Location' => 'lc_request',
            'X-Gifty-Idempotency-Key' => 'key-1',
        ]);
        $second = $this->send($client, []);

        // Assert
        $this->assertSame(1, substr_count(strtolower($first), 'x-gifty-location:'));
        $this->assertStringContainsString("X-Gifty-Location: lc_request\r\n", $first);
        $this->assertStringContainsString("X-Gifty-Idempotency-Key: key-1\r\n", $first);
        $this->assertStringContainsString("Content-Type: application/json\r\n", $first);
        $this->assertStringEndsWith("\r\n\r\n" . '{"amount":1250}', $first);

        $this->assertStringContainsString("x-gifty-location: lc_client\r\n", $second);
        $this->assertStringNotContainsString('key-1', $second);
    }

    /**
     * @param array<string, string> $headers
     */
    private function send(GiftyHttpClient $client, array $headers): string
    {
        try {
            $client->requestWithHeaders('POST', 'redeem', ['amount' => 1250], $headers);
            $this->fail('The request should have timed out.');
        } catch (ConnectionException $e) {
            $this->assertSame(CURLE_OPERATION_TIMEDOUT, $e->getCode());
        }

        $connection = stream_socket_accept($this->socket, 1);
        $this->assertIsResource($connection);

        return (string)stream_get_contents($connection);
    }
}

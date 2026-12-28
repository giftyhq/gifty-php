<?php

namespace Gifty\Client\Tests\Services;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\Services\TransactionService;
use Gifty\Client\Tests\Common\GiftyMockHttpClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Gifty\Client\Services\AbstractService
 * @uses   \Gifty\Client\Services\TransactionService
 */
final class ApiErrorTest extends TestCase
{
    /**
     * @dataProvider errorResponses
     */
    public function testErrorResponse(int $status, string $body, string $expectedMessage): void
    {
        // Arrange
        $httpClient = new GiftyMockHttpClient();
        $httpClient->mockHandler->append(new Response($status, [], $body));

        // Act
        try {
            (new TransactionService($httpClient))->refund('tr_1');
            $this->fail('An ApiException should have been thrown.');
        } catch (ApiException $e) {
            // Assert
            $this->assertSame($expectedMessage, $e->getMessage());
            $this->assertSame($status, $e->getCode());
        }
    }

    /**
     * @return array<string, array{int, string, string}>
     */
    public function errorResponses(): array
    {
        $noData = 'The server response doesn\'t contain data.';

        return [
            'error detail takes precedence over message' => [
                422,
                '{"message":"Message","errors":[{"status":"422","detail":"Detail"}]}',
                'Detail',
            ],
            'message without errors' => [403, '{"message":"Forbidden."}', 'Forbidden.'],
            'message with empty errors' => [422, '{"message":"Not refundable.","errors":[]}', 'Not refundable.'],
            'empty message' => [422, '{"message":""}', $noData],
            'no message' => [500, '{}', $noData],
        ];
    }
}

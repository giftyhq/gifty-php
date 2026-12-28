<?php

namespace Gifty\Client\Tests;

use Gifty\Client\RequestOptions;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Gifty\Client\RequestOptions
 */
final class RequestOptionsTest extends TestCase
{
    public function testHeadersAreEmptyByDefault(): void
    {
        $this->assertSame([], (new RequestOptions())->toHeaders());
    }

    public function testIdempotencyKeyIsCombinedWithHeaders(): void
    {
        // Act
        $options = new RequestOptions(idempotencyKey: 'order_1-redeem', headers: ['X-Gifty-Location' => 'lc_1']);

        // Assert
        $this->assertSame(
            ['X-Gifty-Location' => 'lc_1', 'X-Gifty-Idempotency-Key' => 'order_1-redeem'],
            $options->toHeaders()
        );
    }

    /**
     * @dataProvider validIdempotencyKeys
     */
    public function testValidIdempotencyKeys(string $key): void
    {
        $this->assertSame($key, (new RequestOptions($key))->idempotencyKey);
    }

    /**
     * @return array<string, array<string>>
     */
    public function validIdempotencyKeys(): array
    {
        return [
            'single character' => ['0'],
            'uuid' => ['2f1d4a52-6c1e-4f0e-9a55-0d8a5f2d9b11'],
            'maximum length' => [str_repeat('a', 128)],
        ];
    }

    /**
     * @dataProvider invalidIdempotencyKeys
     */
    public function testInvalidIdempotencyKeys(string $key): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequestOptions($key);
    }

    /**
     * @return array<string, array<string>>
     */
    public function invalidIdempotencyKeys(): array
    {
        return [
            'empty' => [''],
            'too long' => [str_repeat('a', 129)],
            'space' => ['order 1'],
            'trailing newline' => ["order1\n"],
        ];
    }

    /**
     * @dataProvider invalidHeaders
     * @param array<string, string> $headers
     */
    public function testInvalidHeaders(array $headers): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequestOptions(headers: $headers);
    }

    /**
     * @return array<string, array<array<string, string>>>
     */
    public function invalidHeaders(): array
    {
        return [
            'authorization' => [['authorization' => 'Bearer other']],
            'content type' => [['Content-Type' => 'text/plain']],
            'idempotency key' => [['x-gifty-idempotency-key' => 'key']],
            'line break in value' => [['X-Test' => "a\r\nX-Injected: b"]],
            'line break in name' => [["X-Test: a\r\nX-Injected" => 'b']],
            'empty name' => [['' => 'a']],
        ];
    }
}

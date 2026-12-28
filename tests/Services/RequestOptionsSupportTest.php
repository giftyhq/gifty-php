<?php

namespace Gifty\Client\Tests\Services;

use Gifty\Client\HttpClient\GiftyHttpClientInterface;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\GiftCard;
use Gifty\Client\Services\GiftCardService;
use Gifty\Client\Services\GiftCardTransactionService;
use Gifty\Client\Services\LocationService;
use Gifty\Client\Services\PackageService;
use Gifty\Client\Services\TransactionService;
use Gifty\Client\Tests\Common\GiftyMockHttpClient;
use GuzzleHttp\Psr7\Response;
use LogicException;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Gifty\Client\Services\AbstractService
 * @covers \Gifty\Client\Services\GiftCardService
 * @covers \Gifty\Client\Services\GiftCardTransactionService
 * @covers \Gifty\Client\Services\LocationService
 * @covers \Gifty\Client\Services\PackageService
 * @covers \Gifty\Client\Services\TransactionService
 * @uses   \Gifty\Client\RequestOptions
 */
final class RequestOptionsSupportTest extends TestCase
{
    /**
     * @dataProvider serviceCalls
     * @param callable(GiftyMockHttpClient, RequestOptions): mixed $call
     */
    public function testRequestOptionsAreSentAsHeaders(string $method, string $dataFile, callable $call): void
    {
        // Arrange
        $httpClient = new GiftyMockHttpClient();
        $data = (string)file_get_contents('./tests/Data/' . $dataFile);
        $httpClient->mockHandler->append(new Response(200, [], $data));

        // Act
        $call($httpClient, new RequestOptions('key-1', ['X-Gifty-Location' => 'lc_1']));

        // Assert
        $request = $httpClient->mockHandler->getLastRequest();
        $this->assertNotNull($request);
        $this->assertSame($method, $request->getMethod());
        $this->assertSame('key-1', $request->getHeaderLine('X-Gifty-Idempotency-Key'));
        $this->assertSame('lc_1', $request->getHeaderLine('X-Gifty-Location'));
        $this->assertStringNotContainsString('key-1', (string)$request->getBody());
    }

    /**
     * @return array<string, array{string, string, callable(GiftyMockHttpClient, RequestOptions): mixed}>
     */
    public function serviceCalls(): array
    {
        $transaction = 'Transactions/Get.json';
        $body = ['amount' => 1250, 'currency' => 'EUR'];
        $nested = static fn($c) => new GiftCardTransactionService($c, new GiftCard($c, ['id' => 'gc_1', 'code' => 'A']));

        return [
            'giftCards.get' => ['GET', 'GiftCards/Get.json',
                static fn($c, $o) => (new GiftCardService($c))->get('A', $o)],
            'giftCards.redeem' => ['POST', $transaction,
                static fn($c, $o) => (new GiftCardService($c))->redeem('A', $body, $o)],
            'giftCards.issue' => ['POST', $transaction,
                static fn($c, $o) => (new GiftCardService($c))->issue('A', $body, $o)],
            'giftCards.extend' => ['POST', $transaction,
                static fn($c, $o) => (new GiftCardService($c))->extend('A', [], $o)],
            'transactions.all' => ['GET', 'Transactions/All.json',
                static fn($c, $o) => (new TransactionService($c))->all([], $o)],
            'transactions.get' => ['GET', $transaction,
                static fn($c, $o) => (new TransactionService($c))->get('tr_1', $o)],
            'transactions.capture' => ['POST', $transaction,
                static fn($c, $o) => (new TransactionService($c))->capture('tr_1', [], $o)],
            'transactions.release' => ['DELETE', $transaction,
                static fn($c, $o) => (new TransactionService($c))->release('tr_1', [], $o)],
            'transactions.refund' => ['POST', $transaction,
                static fn($c, $o) => (new TransactionService($c))->refund('tr_1', $body, $o)],
            'locations.all' => ['GET', 'Locations/All.json',
                static fn($c, $o) => (new LocationService($c))->all([], $o)],
            'packages.all' => ['GET', 'Packages/All.json',
                static fn($c, $o) => (new PackageService($c))->all([], $o)],
            'packages.get' => ['GET', 'Packages/Get.json',
                static fn($c, $o) => (new PackageService($c))->get('gp_1', $o)],
            'giftCard.transactions.all' => ['GET', 'Transactions/All.json',
                static fn($c, $o) => $nested($c)->all([], $o)],
            'giftCard.transactions.get' => ['GET', $transaction,
                static fn($c, $o) => $nested($c)->get('tr_1', $o)],
            'giftCard.transactions.capture' => ['POST', $transaction,
                static fn($c, $o) => $nested($c)->capture('tr_1', [], $o)],
            'giftCard.transactions.release' => ['DELETE', $transaction,
                static fn($c, $o) => $nested($c)->release('tr_1', [], $o)],
        ];
    }

    public function testClientWithoutHeaderSupportStillWorksWithoutRequestOptions(): void
    {
        // Arrange
        $data = (string)file_get_contents('./tests/Data/Transactions/Get.json');
        $httpClient = $this->createMock(GiftyHttpClientInterface::class);
        $httpClient->expects($this->once())->method('request')->willReturn(new Response(200, [], $data));

        // Act
        (new GiftCardService($httpClient))->redeem('A', ['amount' => 1250], new RequestOptions());
    }

    public function testClientWithoutHeaderSupportThrowsInsteadOfDroppingTheKey(): void
    {
        // Arrange
        $httpClient = $this->createMock(GiftyHttpClientInterface::class);
        $httpClient->expects($this->never())->method('request');

        // Assert
        $this->expectException(LogicException::class);

        // Act
        (new GiftCardService($httpClient))->redeem('A', ['amount' => 1250], new RequestOptions('key-1'));
    }
}

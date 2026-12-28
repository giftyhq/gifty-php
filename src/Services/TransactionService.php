<?php

namespace Gifty\Client\Services;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\Collection;
use Gifty\Client\Resources\Transaction;
use Gifty\Client\Services\Operation\All;
use Gifty\Client\Services\Operation\Get;

/**
 * Class TransactionService
 * @package Gifty\Client\Service
 * @method Transaction[]|Collection all(array $options = [], ?RequestOptions $requestOptions = null)
 * @method Transaction get(string $id, ?RequestOptions $requestOptions = null)
 */
final class TransactionService extends AbstractService
{
    use All;
    use Get;

    protected const API_PATH = 'transactions';

    protected function getResourceClassPath(): string
    {
        return Transaction::class;
    }

    /**
     * @param string $transactionId
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     */
    public function capture(
        string $transactionId,
        array $options = [],
        ?RequestOptions $requestOptions = null
    ): Transaction {
        $path = $this->buildApiPath([$transactionId, 'capture']);
        $response = $this->sendRequest('POST', $path, $options, $requestOptions);
        $resources = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resources);
    }

    /**
     * The API doesn't honour the idempotency key for this request. If a release succeeded but its
     * response was lost, retrying results in an ApiException. Use get() to check the transaction.
     *
     * @param string $transactionId
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     */
    public function release(
        string $transactionId,
        array $options = [],
        ?RequestOptions $requestOptions = null
    ): Transaction {
        $path = $this->buildApiPath([$transactionId]);
        $response = $this->sendRequest('DELETE', $path, $options, $requestOptions);
        $resources = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resources);
    }

    /**
     * @param string $transactionId
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     */
    public function refund(
        string $transactionId,
        array $options = [],
        ?RequestOptions $requestOptions = null
    ): Transaction {
        $path = $this->buildApiPath([$transactionId, 'refund']);
        $response = $this->sendRequest('POST', $path, $options, $requestOptions);
        $resources = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resources);
    }
}

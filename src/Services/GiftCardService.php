<?php

namespace Gifty\Client\Services;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\Exceptions\MissingParameterException;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\GiftCard;
use Gifty\Client\Resources\Transaction;

final class GiftCardService extends AbstractService
{
    protected const API_PATH = 'giftcards';

    protected function getResourceClassPath(): string
    {
        return GiftCard::class;
    }

    /**
     * Retrieve a GiftCard from the API.
     * This method adds the GiftCard code to the GiftCard
     * resource, because it is not returned from the API.
     * @param string $id Code of the GiftCard
     * @param RequestOptions|null $requestOptions
     * @return GiftCard
     * @throws ApiException
     */
    public function get(string $id, ?RequestOptions $requestOptions = null): GiftCard
    {
        $id = GiftCard::cleanCode($id);
        $path = $this->buildApiPath([$id]);
        $response = $this->sendRequest('GET', $path, [], $requestOptions);

        $resource = $this->parseApiResponse($response);
        $resource['code'] = $id;

        return new GiftCard($this->httpClient, (array)$resource);
    }

    /**
     * @param string $id
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     * @throws MissingParameterException
     */
    public function redeem(string $id, array $options = [], ?RequestOptions $requestOptions = null): Transaction
    {
        $id = GiftCard::cleanCode($id);
        $path = $this->buildApiPath([$id, 'redeem']);
        $response = $this->sendRequest('POST', $path, $options, $requestOptions);
        $resource = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resource);
    }

    /**
     * @param string $id
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     * @throws MissingParameterException
     */
    public function issue(string $id, array $options = [], ?RequestOptions $requestOptions = null): Transaction
    {
        $id = GiftCard::cleanCode($id);
        $path = $this->buildApiPath([$id, 'issue']);
        $response = $this->sendRequest('POST', $path, $options, $requestOptions);
        $resource = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resource);
    }

    /**
     * @param string $id
     * @param array<string,string|bool|int> $options
     * @param RequestOptions|null $requestOptions
     * @return Transaction
     * @throws ApiException
     * @throws MissingParameterException
     */
    public function extend(string $id, array $options = [], ?RequestOptions $requestOptions = null): Transaction
    {
        $id = GiftCard::cleanCode($id);
        $path = $this->buildApiPath([$id, 'extend']);
        $response = $this->sendRequest('POST', $path, $options, $requestOptions);
        $resource = $this->parseApiResponse($response);

        return new Transaction($this->httpClient, (array)$resource);
    }
}

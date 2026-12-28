<?php

namespace Gifty\Client\Services\Operation;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\AbstractResource;

trait Get
{
    /**
     * @param string $id
     * @param RequestOptions|null $requestOptions
     * @return AbstractResource
     * @throws ApiException
     */
    public function get(string $id, ?RequestOptions $requestOptions = null): AbstractResource
    {
        $path = $this->buildApiPath([$id]);
        $response = $this->sendRequest('GET', $path, [], $requestOptions);
        $resource = $this->parseApiResponse($response);
        $resourceClass = $this->getResourceClassPath();

        return new $resourceClass($this->httpClient, $resource);
    }
}

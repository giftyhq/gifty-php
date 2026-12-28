<?php

namespace Gifty\Client\Services\Operation;

use Gifty\Client\Exceptions\ApiException;
use Gifty\Client\RequestOptions;
use Gifty\Client\Resources\AbstractResource;
use Gifty\Client\Resources\Collection;

trait All
{
    /**
     * @param array<string, int|bool|string|null> $options
     * @param RequestOptions|null $requestOptions
     * @return Collection<AbstractResource>
     * @throws ApiException
     */
    public function all(array $options = [], ?RequestOptions $requestOptions = null): Collection
    {
        $path = $this->buildApiPath();
        $response = $this->sendRequest('GET', $path, [
            'query' => $options,
        ], $requestOptions);
        $resources = $this->parseApiResponse($response);
        $resourceClass = $this->getResourceClassPath();
        $collection = new Collection();

        foreach ($resources as $key => $object) {
            $collection->append(new $resourceClass($this->httpClient, (array)$object));
        }

        return $collection;
    }
}

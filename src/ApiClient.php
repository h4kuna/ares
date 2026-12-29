<?php declare(strict_types = 1);

namespace h4kuna\Ares;

use h4kuna\Ares\Api\Adis\AdisEndpoint;
use h4kuna\Ares\Api\Ares\AresEndpoint;
use h4kuna\Ares\Api\DataBox\DataBoxEndpoint;
use h4kuna\Ares\Api\Vies\ViesEndpoint;
use h4kuna\Ares\Http\Hydrator\Hydrator;
use h4kuna\Ares\Http\RequestBuilder;
use Psr\Http\Client\ClientInterface;

final readonly class ApiClient
{

	public function __construct(
		private ClientInterface $httpClient,
		private Hydrator $jsonHydrator,
		private Hydrator $xmlHydrator,
		private RequestBuilder $requestBuilder,
	)
	{
	}

	public function ares(): AresEndpoint
	{
		return new AresEndpoint($this->httpClient, $this->jsonHydrator, $this->requestBuilder);
	}

	public function adis(): AdisEndpoint
	{
		return new AdisEndpoint($this->httpClient, $this->xmlHydrator, $this->requestBuilder);
	}

	public function dataBox(): DataBoxEndpoint
	{
		return new DataBoxEndpoint($this->httpClient, $this->xmlHydrator, $this->requestBuilder);
	}

	public function vies(): ViesEndpoint
	{
		return new ViesEndpoint($this->httpClient, $this->jsonHydrator, $this->requestBuilder);
	}

}

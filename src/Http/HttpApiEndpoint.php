<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http;

use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\Hydrator\Hydrator;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

abstract class HttpApiEndpoint
{

	public function __construct(
		protected readonly ClientInterface $httpClient,
		protected readonly Hydrator $hydrator,
		protected readonly RequestBuilder $requestBuilder,
	)
	{
	}

	/**
	 * @param non-empty-string|UriInterface $uri
	 * @param array<string, string> $requestHeaders
	 */
	protected function createGetRequest(
		string|UriInterface $uri,
		array $requestHeaders = [],
	): RequestInterface
	{
		return $this->requestBuilder->create('GET', $uri, $requestHeaders);
	}

	/**
	 * The parameters are sent as JSON in the body.
	 *
	 * @param non-empty-string|UriInterface $uri
	 * @param array<string, mixed> $params
	 * @param array<string, string> $requestHeaders
	 */
	protected function createPostRequest(
		string|UriInterface $uri,
		array $params = [],
		array $requestHeaders = [],
	): RequestInterface
	{
		return $this->createRawPostRequest($uri, JsonBody::create($params), $requestHeaders + [
			'Content-Type' => 'application/json; charset=utf-8',
		]);
	}

	/**
	 * @param non-empty-string|UriInterface $uri
	 * @param array<string, string> $requestHeaders
	 */
	protected function createRawPostRequest(
		string|UriInterface $uri,
		string|StreamInterface|null $body,
		array $requestHeaders = [],
	): RequestInterface
	{
		return $this->requestBuilder->create('POST', $uri, $requestHeaders, $body);
	}

	/**
	 * @param non-empty-string|UriInterface $uri
	 */
	protected function createXmlPostRequest(
		string|UriInterface $uri,
		string $xml,
	): RequestInterface
	{
		return $this->createRawPostRequest($uri, $xml, [
			'Content-Type' => 'application/xml; charset=utf-8',
		]);
	}

	/**
	 * Call is controlled by the specific API methods.
	 */
	abstract protected function handleErrors(ResponseInterface $response): never;

	/**
	 * @throws ServerResponseException
	 */
	protected function sendRequest(RequestInterface $request): ResponseInterface
	{
		try {
			return $this->httpClient->sendRequest($request->withHeader('X-Powered-By', 'h4kuna/ares'));
		} catch (ClientExceptionInterface $e) {
			throw ServerResponseException::fromException($e);
		}
	}

	/**
	 * @param class-string<T> $class
	 * @return T
	 *
	 * @template T of object
	 *
	 * @throws ServerResponseException
	 */
	protected function hydrate(
		ResponseInterface $response,
		string $class,
	): object
	{
		return $this->hydrator->hydrate($response, $class);
	}

}

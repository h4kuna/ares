<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http;

use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use function is_string;

final readonly class RequestBuilder
{

	public function __construct(
		private RequestFactoryInterface $requestFactory,
		private StreamFactoryInterface $streamFactory,
	)
	{
	}

	/**
	 * @param non-empty-string $method
	 * @param non-empty-string|UriInterface $uri
	 * @param array<string, string> $headers
	 */
	public function create(
		string $method,
		string|UriInterface $uri,
		array $headers = [],
		string|StreamInterface|null $body = null,
	): RequestInterface
	{
		$request = $this->requestFactory->createRequest($method, $uri);
		foreach ($headers as $name => $value) {
			$request = $request->withHeader($name, $value);
		}

		if ($body === null) {
			return $request;
		}

		if (is_string($body)) {
			$body = $this->streamFactory->createStream($body);
		}

		return $request->withBody($body);
	}

}

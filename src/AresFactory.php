<?php declare(strict_types = 1);

namespace h4kuna\Ares;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory as GuzzleHttpFactory;
use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Http\Hydrator\JsonHydrator;
use h4kuna\Ares\Http\Hydrator\XmlHydrator;
use h4kuna\Ares\Http\RequestBuilder;
use h4kuna\Ares\Subject\AddressFactory;
use h4kuna\Ares\Subject\DataFactory;
use h4kuna\Ares\Subject\SubjectLoader;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use function class_exists;

class AresFactory
{

	public static float $timeout = 15.0; // seconds, for the built-in Guzzle client only

	public static float $connectTimeout = 5.0;

	public function __construct(
		private ?ClientInterface $client = null,
		private ?StreamFactoryInterface $streamFactory = null,
		private ?RequestFactoryInterface $requestFactory = null,
	)
	{
	}

	public function create(): Ares
	{
		$apiClient = $this->createApiClient();

		return new Ares($apiClient, new SubjectLoader($apiClient->ares(), $apiClient->adis(), new DataFactory(new AddressFactory())));
	}

	public function createApiClient(): ApiClient
	{
		return new ApiClient(
			$this->getClient(),
			new JsonHydrator(),
			new XmlHydrator(),
			new RequestBuilder($this->getRequestFactory(), $this->getStreamFactory()),
		);
	}

	public function getRequestFactory(): RequestFactoryInterface
	{
		return $this->requestFactory ??= self::createGuzzleHttpFactory();
	}

	public function getClient(): ClientInterface
	{
		if ($this->client !== null) {
			return $this->client;
		}

		self::checkGuzzle(GuzzleClient::class);

		return $this->client = new GuzzleClient([
			'timeout' => self::$timeout,
			'connect_timeout' => self::$connectTimeout,
		]);
	}

	public function getStreamFactory(): StreamFactoryInterface
	{
		return $this->streamFactory ??= self::createGuzzleHttpFactory();
	}

	private static function createGuzzleHttpFactory(): GuzzleHttpFactory
	{
		self::checkGuzzle(GuzzleHttpFactory::class);

		return new GuzzleHttpFactory();
	}

	private static function checkGuzzle(string $class): void
	{
		if (class_exists($class) === false) {
			throw new LogicException('Guzzle not found, let implement own solution or install guzzle by: composer require guzzlehttp/guzzle');
		}
	}

}

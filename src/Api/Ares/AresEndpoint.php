<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Ares;

use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\Exception\IdentificationNumberNotFoundException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\HttpApiEndpoint;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use function sprintf;

/**
 * @see https://ares.gov.cz/stranky/vyvojar-info
 */
final class AresEndpoint extends HttpApiEndpoint
{

	/**
	 * @param Sources::SERVICE_*|Sources::CORE|Sources::DIAL $key
	 * @param array<string, mixed> $data
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	public function searchEndpoint(
		string $key,
		array $data = [],
	): stdClass
	{
		return $this->load($this->createPostRequest(AresUrl::forSearch($key), $data));
	}

	/**
	 * @param Sources::SERVICE_*|Sources::CORE $key
	 *
	 * @throws IdentificationNumberNotFoundException
	 * @throws ServerResponseException
	 */
	public function useEndpoint(
		string $key,
		string $in,
	): stdClass
	{
		try {
			return $this->load($this->createGetRequest(AresUrl::forIdentificationNumber($key, $in)));
		} catch (ResultException $e) {
			throw new IdentificationNumberNotFoundException(sprintf('Api: %s. %s', $key, $e->getMessage()), $in, $e);
		}
	}

	/**
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	protected function handleErrors(ResponseInterface $response): never
	{
		throw ResultException::withMessage($this->hydrate($response, AresErrorResponse::class)->message());
	}

	/**
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	private function load(RequestInterface $request): stdClass
	{
		$response = $this->sendRequest($request);
		if ($response->getStatusCode() !== 200) {
			$this->handleErrors($response);
		}

		return $this->hydrate($response, stdClass::class);
	}

}

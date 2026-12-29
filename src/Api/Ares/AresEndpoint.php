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
use function in_array;
use function sprintf;

/**
 * @see https://ares.gov.cz/stranky/vyvojar-info
 */
final class AresEndpoint extends HttpApiEndpoint
{

	private const RESULT_STATUS_CODES = [400, 404];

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
	 * Only a rejected input and a missing record are a result, any other error says nothing about the subject.
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	protected function handleErrors(ResponseInterface $response): never
	{
		$statusCode = $response->getStatusCode();
		$message = sprintf('ARES responded with HTTP status %d.', $statusCode);

		try {
			$error = $this->hydrate($response, AresErrorResponse::class);
		} catch (ServerResponseException $e) {
			throw new ServerResponseException($message, $statusCode, $e);
		}

		if ($error->code === null) {
			throw ServerResponseException::badResponse($message, $statusCode);
		}

		if (in_array($statusCode, self::RESULT_STATUS_CODES, true)) {
			throw ResultException::withMessage($error->message());
		}

		throw ServerResponseException::badResponse("$message {$error->message()}", $statusCode);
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

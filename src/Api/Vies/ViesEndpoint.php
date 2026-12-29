<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Vies;

use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\HttpApiEndpoint;
use h4kuna\Ares\Vies\ViesEntity;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use function is_string;
use function preg_match;
use function substr;

/**
 * @see https://ec.europa.eu/taxation_customs/vies/
 */
final class ViesEndpoint extends HttpApiEndpoint
{

	public static string $url = 'https://ec.europa.eu/taxation_customs/vies/rest-api';

	/**
	 * @throws ServerResponseException
	 */
	public function checkVat(string|ViesEntity $vatNumber): CheckVatResponse
	{
		if (is_string($vatNumber)) {
			$vatNumber = self::createEntity($vatNumber);
		}

		$response = $this->sendRequest($this->createPostRequest(self::$url . '/check-vat-number', $vatNumber->toParam()));
		if ($response->getStatusCode() !== 200) {
			$this->handleErrors($response);
		}

		return $this->hydrate($response, CheckVatResponse::class);
	}

	/**
	 * @throws ServerResponseException
	 */
	public function status(): stdClass
	{
		$response = $this->sendRequest($this->createGetRequest(self::$url . '/check-status'));
		if ($response->getStatusCode() !== 200) {
			$this->handleErrors($response);
		}

		return $this->hydrate($response, stdClass::class);
	}

	/**
	 * @throws ServerResponseException
	 */
	protected function handleErrors(ResponseInterface $response): never
	{
		throw $this->hydrate($response, ViesErrorResponse::class)->toException();
	}

	private static function createEntity(string $vatNumber): ViesEntity
	{
		if (preg_match('/^[A-Z]{2}/', $vatNumber) !== 1) {
			throw new LogicException('Use class ViesEntity instead of string.');
		}

		return new ViesEntity(substr($vatNumber, 2), substr($vatNumber, 0, 2));
	}

}

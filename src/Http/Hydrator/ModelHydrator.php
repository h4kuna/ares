<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http\Hydrator;

use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\CreatableFromArray;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use TypeError;
use function get_debug_type;
use function is_array;
use function is_subclass_of;
use function sprintf;
use const JSON_OBJECT_AS_ARRAY;

/**
 * stdClass::class returns the decoded response as is, any other class must implement CreatableFromArray.
 */
abstract class ModelHydrator implements Hydrator
{

	public function hydrate(
		ResponseInterface $response,
		string $class,
	): object
	{
		$json = $this->toJson((string) $response->getBody());

		if (is_subclass_of($class, CreatableFromArray::class)) {
			$data = self::decode($json, JSON_OBJECT_AS_ARRAY);
			if (is_array($data)) {
				try {
					return $class::createFromArray($data);
				} catch (TypeError $e) { // the service returned a value of another type than documented
					throw ServerResponseException::fromException($e);
				}
			}

			throw self::unexpectedType($data);
		}

		$data = self::decode($json, 0);
		if ($data instanceof $class) {
			return $data;
		}

		if ($class === stdClass::class) {
			throw self::unexpectedType($data);
		}

		throw new LogicException(sprintf('Class %s must implement %s.', $class, CreatableFromArray::class));
	}

	/**
	 * @throws ServerResponseException
	 */
	abstract protected function toJson(string $body): string;

	/**
	 * @throws ServerResponseException
	 */
	private static function decode(
		string $json,
		int $options,
	): mixed
	{
		try {
			return Json::decode($json, $options);
		} catch (JsonException $e) {
			throw ServerResponseException::fromException($e);
		}
	}

	private static function unexpectedType(mixed $data): ServerResponseException
	{
		return ServerResponseException::badResponse(sprintf('Expected object in response, got %s.', get_debug_type($data)));
	}

}

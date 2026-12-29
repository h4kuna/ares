<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http;

use h4kuna\Ares\Exception\LogicException;
use Nette\Utils\Json;
use Nette\Utils\JsonException;

final class JsonBody
{

	/**
	 * @param array<string, mixed> $params
	 */
	public static function create(array $params): ?string
	{
		if ($params === []) {
			return null;
		}

		try {
			return Json::encode($params);
		} catch (JsonException $e) {
			throw new LogicException('Request parameters cannot be encoded as JSON: ' . $e->getMessage(), $e);
		}
	}

}

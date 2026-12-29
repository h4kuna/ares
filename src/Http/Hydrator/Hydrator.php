<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http\Hydrator;

use h4kuna\Ares\Exception\ServerResponseException;
use Psr\Http\Message\ResponseInterface;

interface Hydrator
{

	/**
	 * @param class-string<T> $class
	 * @return T
	 *
	 * @template T of object
	 *
	 * @throws ServerResponseException
	 */
	public function hydrate(
		ResponseInterface $response,
		string $class,
	): object;

}

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Exception;

use RuntimeException as CoreRuntimeException;
use Throwable;

abstract class RuntimeException extends CoreRuntimeException
{

	public function __construct(
		string $message = '',
		?Throwable $previous = null,
	)
	{
		parent::__construct($message, (int) $previous?->getCode(), $previous);
	}

}

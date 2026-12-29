<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Vies;

use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\CreatableFromArray;

/**
 * @implements CreatableFromArray<array{errorWrappers?: list<array{error?: string, message?: string}>}>
 */
final readonly class ViesErrorResponse implements CreatableFromArray
{

	private function __construct(
		public string $error,
		public ?string $message,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		$wrapper = $data['errorWrappers'][0] ?? [];

		return new self(
			$wrapper['error'] ?? throw ServerResponseException::badResponse('Unknown error of VIES.'),
			$wrapper['message'] ?? null,
		);
	}

	public function toException(): ServerResponseException
	{
		if ($this->message === null) {
			return ServerResponseException::badResponse($this->error);
		}

		return ServerResponseException::badResponse("$this->error: $this->message");
	}

}

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Ares;

use h4kuna\Ares\Http\CreatableFromArray;

/**
 * Schema "Chyba". The code is missing when the error does not come from the ARES application, for example an unknown url.
 *
 * @implements CreatableFromArray<array{kod?: ?string, subKod?: ?string, popis?: ?string}>
 */
final readonly class AresErrorResponse implements CreatableFromArray
{

	private function __construct(
		public ?string $code,
		public ?string $subCode,
		public string $description,
	)
	{
	}

	public static function createFromArray(array $data): static
	{
		return new self($data['kod'] ?? null, $data['subKod'] ?? null, $data['popis'] ?? '');
	}

	public function message(): string
	{
		$code = $this->code ?? '0';
		if ($this->subCode !== null) {
			$code .= " ($this->subCode)";
		}

		return "$code: $this->description.";
	}

}

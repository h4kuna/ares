<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Ares;

use h4kuna\Ares\Http\CreatableFromArray;

/**
 * @implements CreatableFromArray<array{kod?: ?string, subKod?: ?string, popis?: ?string}>
 */
final readonly class AresErrorResponse implements CreatableFromArray
{

	private function __construct(
		public string $code,
		public ?string $subCode,
		public string $description,
	)
	{
	}

	public static function createFromArray(array $data): static
	{
		return new self($data['kod'] ?? '0', $data['subKod'] ?? null, $data['popis'] ?? '');
	}

	public function message(): string
	{
		$code = $this->code;
		if ($this->subCode !== null) {
			$code .= " ($this->subCode)";
		}

		return "$code: $this->description.";
	}

}

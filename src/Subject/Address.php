<?php declare(strict_types = 1);

namespace h4kuna\Ares\Subject;

final readonly class Address
{

	public function __construct(
		public ?string $street,
		public ?string $houseNumber,
		public ?string $zip,
		public ?string $city,
		public ?string $cityPost,
		public ?string $cityDistrict,
		public ?string $district,
		public ?string $country,
		public ?string $countryCode,
	)
	{
	}

	/**
	 * The zip code alone is not enough.
	 */
	public function isFilled(): bool
	{
		if ($this->zip === null) {
			return false;
		}

		$other = $this->street
			?? $this->houseNumber
			?? $this->city
			?? $this->cityPost
			?? $this->cityDistrict
			?? $this->district
			?? $this->country
			?? $this->countryCode;

		return $other !== null;
	}

}

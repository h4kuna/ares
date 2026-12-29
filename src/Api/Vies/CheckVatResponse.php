<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Vies;

use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\CreatableFromArray;

/**
 * @implements CreatableFromArray<array{countryCode?: string, vatNumber?: string, requestDate?: string, valid?: bool, requestIdentifier?: string, name?: string, address?: string, traderName?: string, traderStreet?: string, traderPostalCode?: string, traderCity?: string, traderCompanyType?: string, traderNameMatch?: string, traderStreetMatch?: string, traderPostalCodeMatch?: string, traderCityMatch?: string, traderCompanyTypeMatch?: string, errorWrappers?: list<array{error?: string, message?: string}>}>
 */
final readonly class CheckVatResponse implements CreatableFromArray
{

	private function __construct(
		public string $countryCode,
		public string $vatNumber,
		public string $requestDate,
		public bool $valid,
		public string $requestIdentifier,
		public string $name,
		public string $address,
		public string $traderName,
		public string $traderStreet,
		public string $traderPostalCode,
		public string $traderCity,
		public string $traderCompanyType,
		public string $traderNameMatch,
		public string $traderStreetMatch,
		public string $traderPostalCodeMatch,
		public string $traderCityMatch,
		public string $traderCompanyTypeMatch,
	)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		if (($data['errorWrappers'] ?? []) !== []) { // an unavailable member state may be reported with status 200
			throw ViesErrorResponse::createFromArray($data)->toException();
		}

		return new self(
			$data['countryCode'] ?? '',
			$data['vatNumber'] ?? '',
			$data['requestDate'] ?? '',
			$data['valid'] ?? throw ServerResponseException::badResponse('VIES did not return the result of validation.'),
			$data['requestIdentifier'] ?? '',
			$data['name'] ?? '',
			$data['address'] ?? '',
			$data['traderName'] ?? '',
			$data['traderStreet'] ?? '',
			$data['traderPostalCode'] ?? '',
			$data['traderCity'] ?? '',
			$data['traderCompanyType'] ?? '',
			$data['traderNameMatch'] ?? '',
			$data['traderStreetMatch'] ?? '',
			$data['traderPostalCodeMatch'] ?? '',
			$data['traderCityMatch'] ?? '',
			$data['traderCompanyTypeMatch'] ?? '',
		);
	}

}

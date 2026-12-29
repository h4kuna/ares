<?php declare(strict_types = 1);

namespace h4kuna\Ares\Subject;

use h4kuna\Ares\Tool\Strings;
use Nette\Utils\Strings as NetteStrings;
use function trim;

/**
 * @phpstan-type addressTypeRaw array{street?: string, zip?: string, city?: string, house_number?: string, country?: string}
 * @phpstan-type addressType array{street: ?string, zip: ?string, city: ?string, house_number: ?string, country: ?string}
 */
final class AddressParser
{

	public static function houseNumber(
		string $cisloDomovni,
		string $cisloOrientacni,
		string $cisloOrientacniPismeno,
	): ?string
	{
		$houseNumber = Strings::trimNull(trim($cisloDomovni . '/' . $cisloOrientacni, '/'));
		$houseNumber = $houseNumber === '0' ? null : $houseNumber;

		$cisloOrientacniPismeno = Strings::trimNull($cisloOrientacniPismeno);
		if ($cisloOrientacniPismeno !== null) {
			$houseNumber .= $cisloOrientacniPismeno;
		}

		return $houseNumber;
	}

	/**
	 * @return addressType
	 */
	public static function parse(string $address): array
	{
		/** @var ?addressTypeRaw $results */
		$results = NetteStrings::match($address, '~^(?<street>.+) (?<house_number>\d+(?:/\d+)?(\w)?)(?:, (?<district>.+?))?, (?<zip>\d{5}) (?<city>.+?)(, (?<country>.+))?$~');

		if ($results !== null) {
			return self::prepareAddressData($results);
		}

		/** @var ?addressTypeRaw $results */
		$results = NetteStrings::match($address, '~^(?<city>.+), (?<zip>\d{5})(?:, (?<district>.+?))?, (?<street>.+), (?<house_number>\d+(?:/\d+)?(\w)?)$~');

		return self::prepareAddressData($results ?? []);
	}

	/**
	 * @param addressTypeRaw $results
	 * @return addressType
	 */
	private static function prepareAddressData(array $results): array
	{
		return [
			'zip' => $results['zip'] ?? null,
			'street' => $results['street'] ?? null,
			'house_number' => $results['house_number'] ?? null,
			'city' => $results['city'] ?? null,
			'country' => $results['country'] ?? null,
		];
	}

}

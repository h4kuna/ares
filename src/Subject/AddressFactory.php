<?php declare(strict_types = 1);

namespace h4kuna\Ares\Subject;

use Generator;
use h4kuna\Ares\Tool\Strings;
use stdClass;
use function array_key_exists;

/**
 * The first filled address is used: the registered office, then the registers by priority, then the text form.
 *
 * @phpstan-type AresSidlo object{psc?: int, pscTxt?: string, nazevUlice?: string, nazevObce?: string, nazevMestskeCastiObvodu?: string, nazevCastiObce?: string, nazevOkresu?: string, nazevStatu?: string, kodStatu?: string, cisloDomovni?: int, cisloDoAdresy?: string, cisloOrientacni?: int, cisloOrientacniPismeno?: string, textovaAdresa?: string}&stdClass
 * @phpstan-type AresRegister object{datovyZdroj: string, pravniForma?: string, pravniFormaRos?: string, sidlo?: list<object{primarniZaznam?: bool, sidlo?: AresSidlo}&stdClass>}&stdClass
 * @phpstan-type AresAddresses object{pravniForma?: string, pravniFormaRos?: string, sidlo?: AresSidlo, dalsiUdaje?: list<AresRegister>}&stdClass
 */
final class AddressFactory
{

	private const REGISTER_PRIORITY = ['rzp', 'res', 'vr'];

	/**
	 * @param AresAddresses $json
	 */
	public function create(stdClass $json): Address
	{
		$address = new Address(null, null, null, null, null, null, null, null, null);
		foreach (self::candidates($json) as $sidlo) {
			$address = self::fromStructured($sidlo);
			if ($address->isFilled()) {
				return $address;
			}
		}

		if (isset($json->sidlo)) {
			$sidlo = $json->sidlo;
			if (isset($sidlo->textovaAdresa)) {
				return self::fromText($sidlo->textovaAdresa, $address);
			}
		}

		return $address;
	}

	/**
	 * @param AresAddresses $json
	 * @return Generator<int, AresSidlo>
	 */
	private static function candidates(stdClass $json): Generator
	{
		if (isset($json->sidlo)) {
			yield $json->sidlo;
		}

		$registers = self::primaryAddresses($json->dalsiUdaje ?? []);
		foreach (self::REGISTER_PRIORITY as $register) {
			$key = self::registerKey($register, $json);
			if (array_key_exists($key, $registers)) {
				yield $registers[$key];
			}
		}
	}

	/**
	 * @param list<AresRegister> $dalsiUdaje
	 * @return array<string, AresSidlo>
	 */
	private static function primaryAddresses(array $dalsiUdaje): array
	{
		$addresses = [];
		foreach ($dalsiUdaje as $register) {
			foreach ($register->sidlo ?? [] as $sidlo) {
				if (($sidlo->primarniZaznam ?? null) !== true) {
					continue;
				}

				if (isset($sidlo->sidlo)) {
					$addresses[self::registerKey($register->datovyZdroj, $register)] = $sidlo->sidlo;
					break;
				}
			}
		}

		return $addresses;
	}

	/**
	 * @param AresAddresses|AresRegister $json
	 */
	private static function registerKey(
		string $register,
		stdClass $json,
	): string
	{
		if (isset($json->pravniForma)) {
			return "$register|$json->pravniForma";
		}

		if (isset($json->pravniFormaRos)) {
			return "$register|{$json->pravniFormaRos}ROS";
		}

		return "$register|0";
	}

	/**
	 * @param AresSidlo $sidlo
	 */
	private static function fromStructured(stdClass $sidlo): Address
	{
		return new Address(
			Strings::trimNull($sidlo->nazevUlice ?? null),
			AddressParser::houseNumber(
				(string) ($sidlo->cisloDomovni ?? $sidlo->cisloDoAdresy ?? ''),
				(string) ($sidlo->cisloOrientacni ?? ''),
				$sidlo->cisloOrientacniPismeno ?? '',
			),
			Strings::trimNull(Strings::replaceSpace((string) ($sidlo->psc ?? $sidlo->pscTxt ?? ''))), // input is int
			Strings::trimNull($sidlo->nazevObce ?? null),
			Strings::trimNull($sidlo->nazevMestskeCastiObvodu ?? null),
			Strings::trimNull($sidlo->nazevCastiObce ?? null),
			Strings::trimNull($sidlo->nazevOkresu ?? null),
			Strings::trimNull($sidlo->nazevStatu ?? null),
			Strings::trimNull($sidlo->kodStatu ?? null),
		);
	}

	/**
	 * @param Address $incomplete values that the text does not contain
	 */
	private static function fromText(
		string $text,
		Address $incomplete,
	): Address
	{
		$parsed = AddressParser::parse($text);

		return new Address(
			$parsed['street'],
			$parsed['house_number'],
			$parsed['zip'],
			$parsed['city'],
			$incomplete->cityPost,
			$incomplete->cityDistrict,
			$incomplete->district,
			$incomplete->country ?? $parsed['country'],
			$incomplete->countryCode,
		);
	}

}

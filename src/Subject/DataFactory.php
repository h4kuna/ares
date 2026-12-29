<?php declare(strict_types = 1);

namespace h4kuna\Ares\Subject;

use h4kuna\Ares\Ares\Core\Data;
use h4kuna\Ares\Ares\Core\SubjectType;
use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tool\Strings;
use stdClass;

/**
 * @phpstan-import-type AresSidlo from AddressFactory
 * @phpstan-import-type AresRegister from AddressFactory
 * @phpstan-import-type AresAddresses from AddressFactory
 * @phpstan-type AresSubject object{ico: int|string, dic?: string, dicSkDph?: string, obchodniJmeno?: string, seznamRegistraci?: stdClass, czNace?: list<string>, pravniForma?: string, pravniFormaRos?: string, datumVzniku?: string, datumZaniku?: string, sidlo?: AresSidlo, dalsiUdaje?: list<AresRegister>}&stdClass
 */
final class DataFactory
{

	private const NON_EXISTENT_SOURCES = [
		Sources::SERVICE_VR => 'NEEXISTUJICI',
		Sources::SERVICE_RES => 'NEEXISTUJICI',
		Sources::SERVICE_RZP => 'NEEXISTUJICI',
		Sources::SERVICE_NRPZS => 'NEEXISTUJICI',
		Sources::SERVICE_RCNS => 'NEEXISTUJICI',
		Sources::SERVICE_RPSH => 'NEEXISTUJICI',
		Sources::SERVICE_RS => 'NEEXISTUJICI',
		Sources::SERVICE_SZR => 'NEEXISTUJICI',
		Sources::SERVICE_CEU => 'NEEXISTUJICI',
		Sources::SERVICE_ROS => 'NEEXISTUJICI',
		Sources::SER_NO_DPH => 'NEEXISTUJICI',
		Sources::SER_NO_SK_DPH => 'NEEXISTUJICI',
		Sources::SER_NO_IR => 'NEEXISTUJICI',
		Sources::SER_NO_RED => 'NEEXISTUJICI',
		Sources::SER_NO_SD => 'NEEXISTUJICI',
		Sources::SER_NO_MONITOR => 'NEEXISTUJICI',
	];

	public function __construct(private readonly AddressFactory $addressFactory)
	{
	}

	/**
	 * @param AresSubject $json
	 *
	 * @throws ServerResponseException
	 */
	public function create(stdClass $json): Data
	{
		$data = new Data();
		$data->original = $json;

		$data->in = (string) $json->ico;
		$tinGroup = Strings::trimNull($json->dicSkDph ?? null);
		$tinGroup = $tinGroup === 'N/A' ? null : $tinGroup;
		$data->tin = Strings::trimNull($tinGroup ?? $json->dic ?? null);
		/** @var array<Sources::SER*, string> $registrations */
		$registrations = (array) ($json->seznamRegistraci ?? []);
		$data->sources = self::createSources($registrations);

		$data->vat_payer = $data->sources[Sources::SER_NO_DPH] === true;
		$data->company = Strings::trimNull($json->obchodniJmeno ?? null);

		$this->setAddress($data, $json);

		$data->nace = $json->czNace ?? [];
		$data->legal_form_code = isset($json->pravniForma) ? (int) $json->pravniForma : null;
		$data->legal_form_code_ros = isset($json->pravniFormaRos) ? (int) $json->pravniFormaRos : null;

		$data->is_person = self::resolveIsPerson($data->legal_form_code, $data->legal_form_code_ros);

		$data->created = Strings::createDateTime($json->datumVzniku ?? null);
		$data->dissolved = Strings::createDateTime($json->datumZaniku ?? null);
		$data->active = $data->dissolved === null;

		return $data;
	}

	/**
	 * @param array<Sources::SER*, string> $registrations
	 * @return array<Sources::SER*, true|string>
	 */
	private static function createSources(array $registrations): array
	{
		$sources = [];
		foreach ($registrations as $source => $state) {
			$sources[$source] = $state;
			if ($state === 'AKTIVNI') {
				$sources[$source] = true;
			}
		}

		return $sources + self::NON_EXISTENT_SOURCES;
	}

	/**
	 * @param AresAddresses $json
	 */
	private function setAddress(
		Data $data,
		stdClass $json,
	): void
	{
		$address = $this->addressFactory->create($json);
		$data->street = $address->street;
		$data->house_number = $address->houseNumber;
		$data->zip = $address->zip;
		$data->city = $address->city;
		$data->city_post = $address->cityPost;
		$data->city_district = $address->cityDistrict;
		$data->district = $address->district;
		$data->country = $address->country;
		$data->country_code = $address->countryCode;
	}

	private static function resolveIsPerson(
		?int $pravniForma,
		?int $pravniFormaRos,
	): bool
	{
		if ($pravniForma === null && $pravniFormaRos === null) {
			return false;
		} elseif ($pravniForma !== null && $pravniFormaRos !== null) {
			return SubjectType::isPerson($pravniForma);
		} elseif ($pravniForma !== null) {
			return SubjectType::isPerson($pravniForma);
		}

		return SubjectType::isPerson($pravniFormaRos);
	}

}

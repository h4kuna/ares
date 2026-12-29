<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Subject;

use h4kuna\Ares\Ares\Core\Data;
use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\Subject\AddressFactory;
use h4kuna\Ares\Subject\DataFactory;
use h4kuna\Ares\Tests\TestCase;
use Nette\Utils\Json;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 * @phpstan-import-type AresSubject from DataFactory
 */
final class DataFactoryTest extends TestCase
{

	public function testFull(): void
	{
		$data = self::create('{"ico":"27082440","obchodniJmeno":" Alza.cz a.s. ","dic":"CZ27082440","pravniForma":"121","pravniFormaRos":"121","datumVzniku":"2003-08-26","czNace":["461"],"seznamRegistraci":{"stavZdrojeDph":"AKTIVNI","stavZdrojeRzp":"ZANIKLY"},"sidlo":{"psc":17000,"nazevUlice":"Jankovcova","cisloDomovni":1522,"cisloOrientacni":53,"nazevObce":"Praha","nazevMestskeCastiObvodu":"Praha 7","nazevCastiObce":"Holešovice","nazevOkresu":"Praha","nazevStatu":"Česká republika","kodStatu":"CZ"}}');

		Assert::same('27082440', $data->in);
		Assert::same('CZ27082440', $data->tin);
		Assert::same('Alza.cz a.s.', $data->company);
		Assert::true($data->vat_payer);
		Assert::true($data->active);
		Assert::false($data->is_person);
		Assert::same('2003-08-26', $data->created?->format('Y-m-d'));
		Assert::same(['461'], $data->nace);
		Assert::same('ZANIKLY', $data->sources[Sources::SERVICE_RZP]);
		Assert::same('NEEXISTUJICI', $data->sources[Sources::SERVICE_VR]);
		Assert::same(
			['Jankovcova', '1522/53', '17000', 'Praha', 'Praha 7', 'Holešovice', 'Praha', 'Česká republika', 'CZ'],
			[$data->street, $data->house_number, $data->zip, $data->city, $data->city_post, $data->city_district, $data->district, $data->country, $data->country_code],
		);
	}

	public function testMinimal(): void
	{
		$data = self::create('{"ico":"1"}');

		Assert::null($data->zip);
		Assert::null($data->tin);
		Assert::false($data->vat_payer);
		Assert::false($data->is_person);
		Assert::true($data->active);
	}

	/**
	 * @return array<array{string, ?string}>
	 */
	protected function provideTin(): array
	{
		return [
			['{"ico":"1","dic":"CZ1","dicSkDph":"CZ699"}', 'CZ699'],
			['{"ico":"1","dic":"CZ1","dicSkDph":"N/A"}', 'CZ1'],
			['{"ico":"1","dic":""}', null],
		];
	}

	/**
	 * @dataProvider provideTin
	 */
	public function testTin(
		string $json,
		?string $expected,
	): void
	{
		Assert::same($expected, self::create($json)->tin);
	}

	/**
	 * @return array<array{string, bool}>
	 */
	protected function provideIsPerson(): array
	{
		return [
			['{"ico":"1","pravniForma":"101"}', true],
			['{"ico":"1","pravniFormaRos":"101"}', true],
			['{"ico":"1","pravniForma":"112","pravniFormaRos":"101"}', false],
		];
	}

	/**
	 * @dataProvider provideIsPerson
	 */
	public function testIsPerson(
		string $json,
		bool $expected,
	): void
	{
		Assert::same($expected, self::create($json)->is_person);
	}

	public function testDissolved(): void
	{
		Assert::false(self::create('{"ico":"1","datumZaniku":"2020-01-01"}')->active);
	}

	private static function create(string $json): Data
	{
		/** @var AresSubject $object */
		$object = Json::decode($json);

		return (new DataFactory(new AddressFactory()))->create($object);
	}

}

(new DataFactoryTest())->run();

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Subject;

use h4kuna\Ares\Subject\Address;
use h4kuna\Ares\Subject\AddressFactory;
use h4kuna\Ares\Tests\TestCase;
use Nette\Utils\Json;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 * @phpstan-import-type AresAddresses from AddressFactory
 */
final class AddressFactoryTest extends TestCase
{

	private const RES = '{"datovyZdroj":"res","pravniForma":"112","sidlo":[{"primarniZaznam":false,"sidlo":{"psc":1,"nazevObce":"Stará"}},{"primarniZaznam":true,"sidlo":{"psc":67401,"nazevObce":"Trnava","cisloDomovni":32}}]}';
	private const RZP = '{"datovyZdroj":"rzp","pravniForma":"112","sidlo":[{"primarniZaznam":true,"sidlo":{"pscTxt":"100 00","nazevObce":"Praha"}}]}';
	private const TEXT = '{"textovaAdresa":"Mělnická 31, 25002 Brandýs, Česko","kodStatu":"CZ"}';

	/**
	 * @return array<string, array{string, Address}>
	 */
	protected function provideCreate(): array
	{
		$trnava = new Address(null, '32', '67401', 'Trnava', null, null, null, null, null);
		$praha = new Address(null, null, '10000', 'Praha', null, null, null, null, null);
		$empty = new Address(null, null, null, null, null, null, null, null, null);

		return [
			'structured wins' => [
				'{"pravniForma":"112","sidlo":{"psc":60200,"nazevObce":"Brno","cisloDoAdresy":"5","cisloOrientacniPismeno":"a"},"dalsiUdaje":[' . self::RES . ']}',
				new Address(null, '5a', '60200', 'Brno', null, null, null, null, null),
			],
			'primary record of register' => ['{"pravniForma":"112","sidlo":' . self::TEXT . ',"dalsiUdaje":[' . self::RES . ']}', $trnava],
			'priority of registers' => ['{"pravniForma":"112","dalsiUdaje":[' . self::RES . ',' . self::RZP . ']}', $praha],
			'other legal form is ignored, text is used' => [
				'{"pravniForma":"113","sidlo":' . self::TEXT . ',"dalsiUdaje":[' . self::RES . ']}',
				new Address('Mělnická', '31', '25002', 'Brandýs', null, null, null, 'Česko', 'CZ'),
			],
			'legal form ROS' => [
				'{"pravniFormaRos":"7","dalsiUdaje":[{"datovyZdroj":"vr","pravniFormaRos":"7","sidlo":[{"primarniZaznam":true,"sidlo":{"psc":10000,"nazevObce":"Praha"}}]}]}',
				$praha,
			],
			'without legal form' => [
				'{"dalsiUdaje":[{"datovyZdroj":"vr","sidlo":[{"primarniZaznam":true,"sidlo":{"psc":10000,"nazevObce":"Praha"}}]}]}',
				$praha,
			],
			'zip only is not an address' => ['{"sidlo":{"psc":10000}}', new Address(null, null, '10000', null, null, null, null, null, null)],
			'unknown text' => ['{"sidlo":{"textovaAdresa":"nic"}}', $empty],
			'nothing' => ['{}', $empty],
		];
	}

	/**
	 * @dataProvider provideCreate
	 */
	public function testCreate(
		string $json,
		Address $expected,
	): void
	{
		/** @var AresAddresses $object */
		$object = Json::decode($json);

		Assert::equal($expected, (new AddressFactory())->create($object));
	}

}

(new AddressFactoryTest())->run();

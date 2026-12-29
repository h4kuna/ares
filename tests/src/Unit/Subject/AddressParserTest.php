<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Subject;

use h4kuna\Ares\Subject\AddressParser;
use h4kuna\Ares\Tests\TestCase;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class AddressParserTest extends TestCase
{

	/**
	 * @return array<array<mixed>>
	 */
	protected function provideParse(): array
	{
		return [
			[
				'Mělnická 31, 25002 Brandýs n/L. - Stará Boleslav, Česká republika',
				[
					'zip' => '25002',
					'city' => 'Brandýs n/L. - Stará Boleslav',
					'street' => 'Mělnická',
					'house_number' => '31',
					'country' => 'Česká republika',
				],
			],
			[
				'Ruprechtická 319/16a, Liberec I-Staré Město, 46001 Liberec',
				[
					'zip' => '46001',
					'city' => 'Liberec',
					'street' => 'Ruprechtická',
					'house_number' => '319/16a',
					'country' => null,
				],
			],
			[
				'Jankovcova 1522/53, Holešovice, 17000 Praha 1',
				[
					'zip' => '17000',
					'city' => 'Praha 1',
					'street' => 'Jankovcova',
					'house_number' => '1522/53',
					'country' => null,
				],
			],
			[
				'Bělohorská 2428/203, Břevnov, 16900 Praha 6',
				[
					'zip' => '16900',
					'city' => 'Praha 6',
					'street' => 'Bělohorská',
					'house_number' => '2428/203',
					'country' => null,
				],
			],
			[
				'Budovcova 105/4, Budějovické Předměstí, 39701 Písek',
				[
					'zip' => '39701',
					'city' => 'Písek',
					'street' => 'Budovcova',
					'house_number' => '105/4',
					'country' => null,
				],
			],
			[
				'Brno, 60300, Staré Brno, Křídlovická, 24a',
				[
					'zip' => '60300',
					'city' => 'Brno',
					'street' => 'Křídlovická',
					'house_number' => '24a',
					'country' => null,
				],
			],
		];
	}

	/**
	 * @param array<string, string> $expected
	 *
	 * @dataProvider provideParse
	 */
	public function testParse(
		string $address,
		array $expected,
	): void
	{
		Assert::equal($expected, AddressParser::parse($address));
	}

}

(new AddressParserTest())->run();

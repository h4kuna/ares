<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Tool;

use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\IdentificationNumberNotFoundException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Tests\TestCase;
use h4kuna\Ares\Tool\IdentificationNumber;
use h4kuna\Ares\Tool\TaxIdentificationNumber;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use function iterator_to_array;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class NormalizeTest extends TestCase
{

	public function testIdentificationNumber(): void
	{
		Assert::same('00025593', IdentificationNumber::normalize('25593'));
		Assert::same('27082440', IdentificationNumber::normalize(" 27082440\n"));
	}

	/**
	 * @return array<array{string}>
	 */
	protected function provideInvalidIdentificationNumber(): array
	{
		return [[''], ['123456789'], ['123<foo>'], ['../vyhledat'], ['-1'], ['1.5']];
	}

	/**
	 * @dataProvider provideInvalidIdentificationNumber
	 */
	public function testInvalidIdentificationNumber(string $in): void
	{
		$ares = (new AresFactory(new MockClient([])))->create(); // no request is sent

		Assert::exception(static fn () => IdentificationNumber::normalize($in), ResultException::class);
		Assert::exception(static fn () => $ares->loadBasic($in), IdentificationNumberNotFoundException::class);
		Assert::same([], iterator_to_array($ares->loadBasicMulti([$in])));
		Assert::exception(static fn () => $ares->loadDataBox($in), ResultException::class);
	}

	public function testTaxIdentificationNumber(): void
	{
		Assert::same('CZ27082440', TaxIdentificationNumber::normalize('27082440'));
		Assert::same('CZ27082440', TaxIdentificationNumber::normalize(' cz27082440 '));
		Assert::same('SK2020317068', TaxIdentificationNumber::normalize('SK2020317068'));
	}

	/**
	 * @return array<array{string}>
	 */
	protected function provideInvalidTaxIdentificationNumber(): array
	{
		return [[''], ['CZ'], ['CZ270824<40'], ['1.5'], ['CZ1234567890123456789']];
	}

	/**
	 * @dataProvider provideInvalidTaxIdentificationNumber
	 */
	public function testInvalidTaxIdentificationNumber(string $tin): void
	{
		$adis = (new AresFactory(new MockClient([])))->createApiClient()->adis(); // no request is sent

		Assert::exception(static fn () => TaxIdentificationNumber::normalize($tin), ResultException::class);
		Assert::exception(static fn () => $adis->statusBusinessSubject($tin), ResultException::class);
		Assert::same([], iterator_to_array($adis->statusBusinessSubjects(['a' => $tin])));
	}

}

(new NormalizeTest())->run();

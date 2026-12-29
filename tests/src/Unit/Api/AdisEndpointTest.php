<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Api;

use GuzzleHttp\Psr7\Response;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use function iterator_to_array;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class AdisEndpointTest extends TestCase
{

	private const OK = '<status statusCode="0" statusText="OK"/>';
	private const PAYER = '<statusSubjektu typSubjektu="PLATCE_DPH" dic="CZ1" nespolehlivyPlatce="NE" cisloFu="13"><adresa><uliceCislo/><castObce>Nusle  </castObce></adresa></statusSubjektu>';
	private const UNRELIABLE = '<statusSubjektu typSubjektu="SKUPINA_DPH" dic="CZ2" nespolehlivyPlatce="ANO"/>';
	private const MISSING = '<statusSubjektu typSubjektu="NENALEZEN" dic="CZ3" nespolehlivyPlatce="NENALEZEN"/>';

	public function testOneSubject(): void
	{
		$adis = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::contains('<roz:dic>CZ1</roz:dic>', (string) $request->getBody());
			Assert::same('application/xml; charset=utf-8', $request->getHeaderLine('Content-Type'));

			return new Response(200, [], self::envelope(self::OK . self::PAYER));
		})))->createApiClient()->adis();
		$subject = $adis->statusBusinessSubject('1');

		Assert::true($subject->exists);
		Assert::true($subject->isVatPayer);
		Assert::true($subject->reliable);
		Assert::same('13', $subject->taxOfficeNumber);
		Assert::same(['castObce' => 'Nusle'], (array) $subject->address);
	}

	public function testMoreSubjectsKeepKeys(): void
	{
		$adis = (new AresFactory(new MockClient(new Response(200, [], self::envelope(self::OK . self::PAYER . self::UNRELIABLE . self::MISSING)))))->createApiClient()->adis();
		$subjects = iterator_to_array($adis->statusBusinessSubjects(['a' => 'CZ1', 'b' => 'cz2', 'c' => '3', 'd' => '1']));

		Assert::same($subjects['a'], $subjects['d']);
		Assert::false($subjects['b']->reliable);
		Assert::null($subjects['b']->address);
		Assert::false($subjects['c']->exists);
		Assert::null($subjects['c']->reliable);
	}

	public function testPayerWithoutReliabilityIsUnknown(): void
	{
		$body = self::envelope(self::OK . '<statusSubjektu typSubjektu="PLATCE_DPH" dic="CZ1"/>');
		$adis = (new AresFactory(new MockClient(new Response(200, [], $body))))->createApiClient()->adis();

		Assert::null($adis->statusBusinessSubject('CZ1')->reliable);
	}

	/**
	 * @return array<array{int, string, string}>
	 */
	protected function provideError(): array
	{
		return [
			[200, self::envelope('<status statusCode="3" statusText="Limit"/>'), 'Limit'],
			[200, self::envelope(''), 'Broken response xml response.'],
			[200, self::envelope(self::OK), 'ADIS did not return the subject "CZ1".'],
			[200, self::envelope(self::OK . self::MISSING), 'ADIS did not return the subject "CZ1".'],
			[200, 'x', 'Broken response xml response.'],
			[200, '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"><soapenv:Body/></soapenv:Envelope>', 'Missing content of the SOAP body.'],
			[500, '<soapenv:Envelope/>', 'ADIS responded with HTTP status 500.'],
		];
	}

	/**
	 * @dataProvider provideError
	 */
	public function testError(
		int $statusCode,
		string $body,
		string $message,
	): void
	{
		$adis = (new AresFactory(new MockClient(new Response($statusCode, [], $body))))->createApiClient()->adis();

		Assert::exception(
			static fn () => $adis->statusBusinessSubject('CZ1'),
			ServerResponseException::class,
			$message,
		);
	}

	private static function envelope(string $content): string
	{
		return <<<XML
		<?xml version="1.0" encoding="utf-8"?>
		<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"><soapenv:Header/><soapenv:Body><StatusNespolehlivySubjektRozsirenyResponse xmlns="http://adis.mfcr.cz/rozhraniCRPDPH/">$content</StatusNespolehlivySubjektRozsirenyResponse></soapenv:Body></soapenv:Envelope>
		XML;
	}

}

(new AdisEndpointTest())->run();

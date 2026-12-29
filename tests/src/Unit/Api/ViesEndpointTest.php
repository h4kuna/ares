<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Api;

use GuzzleHttp\Psr7\Response;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class ViesEndpointTest extends TestCase
{

	/**
	 * @return array<array<string>>
	 */
	protected function provideCheckVatRejectsVatNumberWithoutCountryPrefix(): array
	{
		return [
			['12345678'], // no country prefix
			['1CZ2345678'], // country code not at the beginning
			['cz12345678'], // lowercase prefix
		];
	}

	/**
	 * @dataProvider provideCheckVatRejectsVatNumberWithoutCountryPrefix
	 */
	public function testCheckVatRejectsVatNumberWithoutCountryPrefix(string $vatNumber): void
	{
		$vies = (new AresFactory(new MockClient([])))->createApiClient()->vies();

		Assert::exception(
			static fn () => $vies->checkVat($vatNumber),
			LogicException::class,
		);
	}

	public function testCheckVat(): void
	{
		$ares = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same('https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number', (string) $request->getUri());
			Assert::same('application/json; charset=utf-8', $request->getHeaderLine('Content-Type'));
			Assert::same('h4kuna/ares', $request->getHeaderLine('X-Powered-By'));
			Assert::same('{"vatNumber":"27082440","countryCode":"CZ"}', (string) $request->getBody());

			return new Response(200, [], '{"countryCode":"CZ","vatNumber":"27082440","valid":true,"name":"Alza.cz a.s."}');
		})))->create();
		$response = $ares->checkVatVies('CZ27082440');

		Assert::true($response->valid);
		Assert::same('Alza.cz a.s.', $response->name);
		Assert::same('', $response->traderName);
	}

	public function testEmptyErrorWrappersAreNotError(): void
	{
		$ares = (new AresFactory(new MockClient(new Response(200, [], '{"valid":true,"errorWrappers":[]}'))))->create();

		Assert::true($ares->checkVatVies('CZ27082440')->valid);
	}

	/**
	 * @return array<array{int, string, string}>
	 */
	protected function provideError(): array
	{
		return [
			[400, '{"errorWrappers":[{"error":"VOW-ERR-2600","message":"Bad number"}]}', 'VOW-ERR-2600: Bad number'],
			[200, '{"errorWrappers":[{"error":"MS_UNAVAILABLE"}]}', 'MS_UNAVAILABLE'],
			[500, '{}', 'Unknown error of VIES.'],
			[200, '{}', 'VIES did not return the result of validation.'],
			[200, '{"valid":"true"}', '%a%must be of type bool, string given%a%'],
			[502, '<html>', 'Syntax error%A?%'],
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
		$ares = (new AresFactory(new MockClient(new Response($statusCode, [], $body))))->create();

		Assert::exception(
			static fn () => $ares->checkVatVies('CZ27082440'),
			ServerResponseException::class,
			$message,
		);
	}

}

(new ViesEndpointTest())->run();

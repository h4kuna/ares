<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Api;

use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Response;
use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\IdentificationNumberNotFoundException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Psr\Http\Message\RequestInterface;
use stdClass;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use function assert;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class AresEndpointTest extends TestCase
{

	private const ERROR = '{"kod":"NENALEZENO","popis":"Nic","subKod":"SUBJEKT"}';

	public function testUseEndpoint(): void
	{
		$ares = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::same('GET', $request->getMethod());
			Assert::same('https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ekonomicke-subjekty-vr/00000123', (string) $request->getUri());

			return new Response(200, [], '{"ico":"00000123","sidlo":{"psc":10000}}');
		})))->create();
		$json = $ares->getAresClient()->useEndpoint(Sources::SERVICE_VR, '123');

		assert($json->sidlo instanceof stdClass);
		Assert::same(10_000, $json->sidlo->psc);
	}

	public function testUseEndpointNotFound(): void
	{
		$endpoint = (new AresFactory(new MockClient(new Response(404, [], self::ERROR))))->createApiClient()->ares();

		$e = Assert::exception(
			static fn () => $endpoint->useEndpoint(Sources::CORE, '123'),
			IdentificationNumberNotFoundException::class,
			'Api: ares. NENALEZENO (SUBJEKT): Nic.',
		);
		assert($e instanceof IdentificationNumberNotFoundException);
		Assert::same('123', $e->getIn());
	}

	public function testSearchEndpoint(): void
	{
		$endpoint = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::same('POST', $request->getMethod());
			Assert::same('https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ciselniky-nazevniky/vyhledat', (string) $request->getUri());
			Assert::same('{"kodCiselniku":"PravniForma"}', (string) $request->getBody());

			return new Response(200, [], '{"ciselniky":[]}');
		})))->createApiClient()->ares();
		$json = $endpoint->searchEndpoint(Sources::DIAL, ['kodCiselniku' => 'PravniForma']);

		Assert::same([], $json->ciselniky);
	}

	public function testSearchEndpointError(): void
	{
		$endpoint = (new AresFactory(new MockClient(new Response(400, [], self::ERROR))))->createApiClient()->ares();

		Assert::exception(
			static fn () => $endpoint->searchEndpoint(Sources::CORE),
			ResultException::class,
			'NENALEZENO (SUBJEKT): Nic.',
		);
	}

	/**
	 * @return array<array{int, string}>
	 */
	protected function provideBrokenResponse(): array
	{
		return [
			[200, ''],
			[200, '[]'],
			[200, '<html>'],
			[503, '<html>'],
			[503, '{"kod":503}'],
		];
	}

	/**
	 * @dataProvider provideBrokenResponse
	 */
	public function testBrokenResponse(
		int $statusCode,
		string $body,
	): void
	{
		$endpoint = (new AresFactory(new MockClient(new Response($statusCode, [], $body))))->createApiClient()->ares();

		Assert::exception(
			static fn () => $endpoint->useEndpoint(Sources::CORE, '123'),
			ServerResponseException::class,
		);
	}

	/**
	 * @return array<string, array{int, string, string}>
	 */
	protected function provideServerErrorIsNotMissingSubject(): array
	{
		return [
			'unauthorized' => [401, '{"kod":"NEPRIHLASENY_UZIVATEL","popis":"Nic"}', 'ARES responded with HTTP status 401. NEPRIHLASENY_UZIVATEL: Nic.'],
			'forbidden' => [403, '{"kod":"NENI_OPRAVNENI","popis":"Nic"}', 'ARES responded with HTTP status 403. NENI_OPRAVNENI: Nic.'],
			'too many requests' => [429, '{"kod":"OBECNA_CHYBA","popis":"Limit"}', 'ARES responded with HTTP status 429. OBECNA_CHYBA: Limit.'],
			'server error' => [500, '{"kod":"OBECNA_CHYBA","popis":"Nic"}', 'ARES responded with HTTP status 500. OBECNA_CHYBA: Nic.'],
			'unavailable' => [503, '<html>', 'ARES responded with HTTP status 503.'],
			'unknown url' => [404, '{"status":404,"error":"Not Found"}', 'ARES responded with HTTP status 404.'],
		];
	}

	/**
	 * @dataProvider provideServerErrorIsNotMissingSubject
	 */
	public function testServerErrorIsNotMissingSubject(
		int $statusCode,
		string $body,
		string $message,
	): void
	{
		$response = new Response($statusCode, [], $body);
		$ares = (new AresFactory(new MockClient([$response, $response])))->create();

		Assert::exception(static fn () => $ares->loadBasic('27082440'), ServerResponseException::class, $message, $statusCode);
		Assert::exception(static fn () => $ares->getAresClient()->searchEndpoint(Sources::CORE), ServerResponseException::class, $message, $statusCode);
	}

	public function testRejectedInputIsMissingSubject(): void
	{
		$ares = (new AresFactory(new MockClient(new Response(400, [], '{"kod":"CHYBA_VSTUPU","popis":"Nic"}'))))->create();

		Assert::exception(static fn () => $ares->loadBasic('00000000'), IdentificationNumberNotFoundException::class);
	}

	public function testClientExceptionIsWrapped(): void
	{
		$exception = new TransferException('Connection refused');
		$endpoint = (new AresFactory(new MockClient(static fn () => throw $exception)))->createApiClient()->ares();

		$e = Assert::exception(
			static fn () => $endpoint->useEndpoint(Sources::CORE, '123'),
			ServerResponseException::class,
			'Connection refused',
		);
		Assert::same($exception, $e?->getPrevious());
	}

}

(new AresEndpointTest())->run();

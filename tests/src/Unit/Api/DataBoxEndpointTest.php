<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Api;

use GuzzleHttp\Psr7\Response;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use Tester\Assert;
use Throwable;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class DataBoxEndpointTest extends TestCase
{

	/**
	 * @return array<array{string, list<string>}>
	 */
	protected function provideLoad(): array
	{
		return [
			['<GetInfoResponse xmlns="http://seznam.gov.cz/ovm/ws/v1"/>', []],
			['<R><Osoba><ISDS>a</ISDS></Osoba></R>', ['a']],
			['<R><Osoba><ISDS>a</ISDS></Osoba><Osoba><ISDS>b</ISDS></Osoba></R>', ['a', 'b']],
		];
	}

	/**
	 * @param list<string> $expected
	 *
	 * @dataProvider provideLoad
	 */
	public function testLoad(
		string $body,
		array $expected,
	): void
	{
		$ares = (new AresFactory(new MockClient(static function (RequestInterface $request) use ($body): Response {
			Assert::contains('<Ico>27082440</Ico>', (string) $request->getBody());

			return new Response(200, [], $body);
		})))->create();

		$actual = [];
		foreach ($ares->loadDataBox('27082440') as $dataBox) {
			$actual[] = $dataBox->ISDS;
		}

		Assert::same($expected, $actual);
	}

	public function testInputIsEscaped(): void
	{
		$ares = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::contains('<Ico>1&lt;/Ico&gt;&amp;</Ico>', (string) $request->getBody());

			return new Response(200, [], '<R><Osoba><ISDS>a</ISDS></Osoba></R>');
		})))->create();

		Assert::count(1, $ares->loadDataBox('1</Ico>&'));
	}

	/**
	 * @return array<array{int, string, class-string<Throwable>, string}>
	 */
	protected function provideError(): array
	{
		return [
			[200, '<R><Message>IC is invalid</Message></R>', ResultException::class, 'IC is invalid'],
			[200, '<R><Unknown>a</Unknown></R>', ServerResponseException::class, 'Unexpected content of the data box response.'],
			[503, '<R/>', ServerResponseException::class, 'Data box service responded with HTTP status 503.'],
		];
	}

	/**
	 * @param class-string<Throwable> $class
	 *
	 * @dataProvider provideError
	 */
	public function testError(
		int $statusCode,
		string $body,
		string $class,
		string $message,
	): void
	{
		$ares = (new AresFactory(new MockClient(new Response($statusCode, [], $body))))->create();

		Assert::exception(static fn () => $ares->loadDataBox('1'), $class, $message);
	}

}

(new DataBoxEndpointTest())->run();

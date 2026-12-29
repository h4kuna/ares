<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit\Subject;

use GuzzleHttp\Psr7\Response;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\AdisResponseException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Psr\Http\Message\RequestInterface;
use StrictPhp\HttpClients\Clients\Mock\MockClient;
use StrictPhp\HttpClients\Clients\Mock\TestQueue;
use Tester\Assert;
use function array_keys;
use function assert;
use function iterator_to_array;

require_once __DIR__ . '/../../../bootstrap.php';

/**
 * @testCase
 */
final class SubjectLoaderTest extends TestCase
{

	private const ADIS = '<e:Envelope xmlns:e="http://schemas.xmlsoap.org/soap/envelope/"><e:Body><R><status statusCode="0" statusText="OK"/><statusSubjektu typSubjektu="IDENTIFIKOVANA_OSOBA" dic="CZ1" nespolehlivyPlatce="NENALEZEN"/></R></e:Body></e:Envelope>';

	public function testLoadSetsAdis(): void
	{
		$data = (new AresFactory(new MockClient([
			new Response(200, [], '{"ico":"00000001","dic":"CZ1"}'),
			new Response(200, [], self::ADIS),
		])))->create()->loadBasic('1');

		Assert::same('CZ1', $data->tin);
		Assert::false($data->vat_payer);
		Assert::true($data->adis?->exists);
	}

	public function testLoadWithoutTinDoesNotCallAdis(): void
	{
		$queue = new TestQueue([
			new Response(200, [], '{"ico":"00000001"}'),
			new Response(200, [], self::ADIS),
		]);

		Assert::null((new AresFactory(new MockClient($queue)))->create()->loadBasic('1')->adis);
		Assert::false($queue->isEmpty());
	}

	public function testLoadProvidesDataWhenAdisFails(): void
	{
		$ares = (new AresFactory(new MockClient([
			new Response(200, [], '{"ico":"00000001","dic":"CZ1"}'),
			new Response(500),
		])))->create();

		$e = Assert::exception(static fn () => $ares->loadBasic('1'), AdisResponseException::class);
		assert($e instanceof AdisResponseException);
		Assert::same('00000001', $e->data->in);
	}

	public function testInvalidTinFromAresIsAdisFailure(): void
	{
		$subject = '{"ico":"00000001","dic":"CZ<1>"}';
		$ares = (new AresFactory(new MockClient([
			new Response(200, [], $subject),
			new Response(200, [], "{\"ekonomickeSubjekty\":[$subject]}"),
		])))->create();

		Assert::exception(static fn () => $ares->loadBasic('1'), AdisResponseException::class);
		Assert::null(iterator_to_array($ares->loadBasicMulti(['a' => '1']))['a']->adis);
	}

	public function testLoadMultiSkipsInvalidNumbers(): void
	{
		$ares = (new AresFactory(new MockClient([
			static function (RequestInterface $request): Response {
				Assert::same('{"ico":["00000001","00000002"],"pocet":100}', (string) $request->getBody());

				return new Response(200, [], '{"ekonomickeSubjekty":[{"ico":"00000001","dic":"CZ1"},{"ico":"00000002","dic":"CZ<2>"}]}');
			},
			new Response(200, [], self::ADIS),
		])))->create();
		$result = iterator_to_array($ares->loadBasicMulti(['a' => ' 1 ', 'b' => 'abc', 'c' => '', 'd' => '123456789', 'e' => '2']));

		Assert::same(['a', 'e'], array_keys($result));
		Assert::true($result['a']->adis?->exists);
		Assert::null($result['e']->adis);
	}

	public function testInvalidDateFromAres(): void
	{
		$ares = (new AresFactory(new MockClient(new Response(200, [], '{"ico":"00000001","datumVzniku":"foo"}'))))->create();

		Assert::exception(static fn () => $ares->loadBasic('1'), ServerResponseException::class);
	}

	public function testLoadMulti(): void
	{
		$ares = (new AresFactory(new MockClient([
			static function (RequestInterface $request): Response {
				Assert::same('{"ico":["00000001","00000002","00000003"],"pocet":100}', (string) $request->getBody());

				return new Response(200, [], '{"ekonomickeSubjekty":[{"ico":"00000001","dic":"CZ1"},{"ico":"00000002"}]}');
			},
			new Response(200, [], self::ADIS),
		])))->create();
		$result = iterator_to_array($ares->loadBasicMulti(['a' => '1', 'b' => 2, 'c' => '00000001', 'd' => '3']));

		Assert::same(['a', 'c', 'b'], array_keys($result));
		Assert::same($result['a'], $result['c']);
		Assert::true($result['a']->adis?->exists);
		Assert::null($result['b']->adis);
	}

	public function testLoadMultiSendsIdentificationNumbersAsStrings(): void
	{
		$ares = (new AresFactory(new MockClient(static function (RequestInterface $request): Response {
			Assert::same('{"ico":["27082440","00000001"],"pocet":100}', (string) $request->getBody());

			return new Response(200, [], '{"ekonomickeSubjekty":[{"ico":"27082440"}]}');
		})))->create();

		Assert::count(1, iterator_to_array($ares->loadBasicMulti(['27082440', 1])));
	}

	public function testLoadMultiIgnoresAdisFailure(): void
	{
		$ares = (new AresFactory(new MockClient([
			new Response(200, [], '{"ekonomickeSubjekty":[{"ico":"00000001","dic":"CZ1"}]}'),
			new Response(500),
		])))->create();
		$result = iterator_to_array($ares->loadBasicMulti(['a' => '1']));

		Assert::same('CZ1', $result['a']->tin);
		Assert::null($result['a']->adis);
	}

}

(new SubjectLoaderTest())->run();

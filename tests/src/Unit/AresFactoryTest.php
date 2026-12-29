<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests\Unit;

use h4kuna\Ares\Api\Ares\AresUrl;
use h4kuna\Ares\AresFactory;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tests\TestCase;
use Tester\Assert;
use function assert;
use function fclose;
use function is_resource;
use function microtime;
use function stream_socket_get_name;
use function stream_socket_server;

require_once __DIR__ . '/../../bootstrap.php';

/**
 * @testCase
 */
final class AresFactoryTest extends TestCase
{

	public function testDefaultClientHasTimeout(): void
	{
		$server = stream_socket_server('tcp://127.0.0.1:0'); // accepts a connection, but never responds
		assert(is_resource($server));
		AresUrl::$baseUrl = 'http://' . stream_socket_get_name($server, false);
		AresFactory::$timeout = 0.3;

		$ares = (new AresFactory())->create();
		$start = microtime(true);
		Assert::exception(static fn () => $ares->loadBasic('27082440'), ServerResponseException::class, '%a%timed out%a%');
		Assert::true(microtime(true) - $start < 5);

		fclose($server);
	}

}

(new AresFactoryTest())->run();

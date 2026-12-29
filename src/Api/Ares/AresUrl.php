<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Ares;

use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Tool\IdentificationNumber;
use function array_key_exists;
use function sprintf;
use function str_replace;

/**
 * The properties are public so that a change of the API address does not require a new release.
 */
final class AresUrl
{

	public static string $baseUrl = 'https://ares.gov.cz/ekonomicke-subjekty-v-be/rest';

	/**
	 * @var array<string, string>
	 */
	public static array $endpoints = [
		Sources::SERVICE_VR => '/ekonomicke-subjekty-vr/{ico}',
		Sources::SERVICE_RES => '/ekonomicke-subjekty-res/{ico}',
		Sources::SERVICE_RZP => '/ekonomicke-subjekty-rzp/{ico}',
		Sources::SERVICE_NRPZS => '/ekonomicke-subjekty-nrpzs/{ico}',
		Sources::SERVICE_RCNS => '/ekonomicke-subjekty-rcns/{ico}',
		Sources::SERVICE_RPSH => '/ekonomicke-subjekty-rpsh/{ico}',
		Sources::SERVICE_RS => '/ekonomicke-subjekty-rs/{ico}',
		Sources::SERVICE_SZR => '/ekonomicke-subjekty-szr/{ico}',
		Sources::SERVICE_ROS => '/ekonomicke-subjekty-ros/{ico}',
		Sources::SERVICE_CEU => '/ekonomicke-subjekty-ceu/{ico}',
		Sources::CORE => '/ekonomicke-subjekty/{ico}',
		Sources::DIAL => '/ciselniky-nazevniky/{ico}',
	];

	public static function exists(string $source): bool
	{
		return array_key_exists($source, self::$endpoints);
	}

	/**
	 * @param Sources::SERVICE_*|Sources::DIAL|Sources::CORE $source
	 * @return non-empty-string
	 */
	public static function forSearch(string $source): string
	{
		return self::create($source, 'vyhledat');
	}

	/**
	 * @param Sources::SERVICE_*|Sources::CORE $source
	 * @return non-empty-string
	 *
	 * @throws ResultException
	 */
	public static function forIdentificationNumber(
		string $source,
		string $in,
	): string
	{
		return self::create($source, IdentificationNumber::normalize($in));
	}

	/**
	 * @return non-empty-string
	 */
	private static function create(
		string $source,
		string $lastSegment,
	): string
	{
		if (self::exists($source) === false) {
			throw new LogicException(sprintf('Endpoint %s does not exists.', $source));
		}

		$url = str_replace('{ico}', $lastSegment, self::$baseUrl . self::$endpoints[$source]);
		if ($url === '') {
			throw new LogicException(sprintf('Url of endpoint %s is empty.', $source));
		}

		return $url;
	}

}

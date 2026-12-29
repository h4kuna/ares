<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use h4kuna\Ares\Exception\LogicException;
use h4kuna\Ares\Exception\ServerResponseException;
use Throwable;
use function get_debug_type;
use function htmlspecialchars;
use function is_string;
use function sprintf;
use function str_replace;
use function trim;
use const ENT_QUOTES;
use const ENT_XML1;

final class Strings
{

	public static function trimNull(?string $v): ?string
	{
		if ($v === null) {
			return null;
		}

		$string = trim($v);
		if ($string === '') {
			return null;
		}

		return $string;
	}

	public static function escapeXml(string $string): string
	{
		return htmlspecialchars($string, ENT_XML1 | ENT_QUOTES);
	}

	public static function replaceSpace(string $string): string
	{
		return str_replace(' ', '', $string);
	}

	/**
	 * @return ($date is null ? null : DateTimeImmutable)
	 *
	 * @throws ServerResponseException
	 */
	public static function createDateTime(?string $date): ?DateTimeImmutable
	{
		if ($date === null) {
			return null;
		}

		try {
			return new DateTimeImmutable($date, new DateTimeZone('Europe/Prague'));
		} catch (Throwable $e) {
			throw ServerResponseException::fromException($e);
		}
	}

	public static function exportDate(DateTimeInterface $date): string
	{
		return $date->format(DateTimeInterface::RFC3339);
	}

	public static function fromMixed(mixed $value): ?string
	{
		if (is_string($value) || $value === null) {
			return self::trimNull($value);
		}

		throw new LogicException(sprintf('Expected string or null, got %s.', get_debug_type($value)));
	}

	public static function fromMixedStrict(mixed $value): string
	{
		return self::fromMixed($value) ?? throw new LogicException(sprintf('Expected string, got %s.', get_debug_type($value)));
	}

}

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use Closure;
use h4kuna\Ares\Exception\ResultException;
use function array_chunk;
use function array_keys;
use function array_map;
use function strval;

final class Batch
{

	/**
	 * Values rejected by the callback are skipped.
	 *
	 * @param Closure(string): string $callback
	 * @param array<NAME, string|int> $list
	 * @return array<string, array<(int&NAME)|(NAME&string)>>
	 *
	 * @template NAME
	 */
	public static function checkDuplicities(
		array $list,
		Closure $callback,
	): array
	{
		$duplicity = [];
		foreach ($list as $name => $value) {
			try {
				$newValue = $callback((string) $value);
			} catch (ResultException $e) {
				continue;
			}

			$duplicity[$newValue][] = $name;
		}

		return $duplicity;
	}

	/**
	 * @param array<string, array<NAME>> $list
	 * @param int<1, max> $batch
	 * @return list<non-empty-list<string>>
	 *
	 * @template NAME
	 */
	public static function chunk(
		array $list,
		int $batch,
	): array
	{
		return array_chunk(array_map(strval(...), array_keys($list)), $batch); // PHP casts numeric keys to int
	}

}

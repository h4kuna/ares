<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use h4kuna\Ares\Exception\ResultException;
use function preg_match;
use function sprintf;
use function str_pad;
use function trim;
use const STR_PAD_LEFT;

final class IdentificationNumber
{

	/**
	 * @throws ResultException
	 */
	public static function normalize(string $in): string
	{
		$number = trim($in);
		if (preg_match('/^\d{1,8}$/D', $number) !== 1) {
			throw ResultException::withMessage(sprintf('Identification number must contain 1 to 8 digits, "%s" given.', $in));
		}

		return str_pad($number, 8, '0', STR_PAD_LEFT);
	}

}

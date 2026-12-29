<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use h4kuna\Ares\Exception\ResultException;
use function ctype_digit;
use function preg_match;
use function sprintf;
use function strtoupper;
use function trim;

final class TaxIdentificationNumber
{

	/**
	 * @throws ResultException
	 */
	public static function normalize(string $tin): string
	{
		$number = strtoupper(trim($tin));
		if (ctype_digit($number)) {
			$number = "CZ$number";
		}

		if (preg_match('/^[A-Z]{2}[A-Z0-9]{1,18}$/D', $number) !== 1) {
			throw ResultException::withMessage(sprintf('Tax identification number must contain a country code and 1 to 18 letters or digits, "%s" given.', $tin));
		}

		return $number;
	}

}

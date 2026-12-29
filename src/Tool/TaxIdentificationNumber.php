<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use function is_numeric;
use function strtoupper;

final class TaxIdentificationNumber
{

	public static function normalize(string $tin): string
	{
		if (is_numeric($tin)) {
			return "CZ$tin";
		}

		return strtoupper($tin);
	}

}

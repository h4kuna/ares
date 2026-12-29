<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tool;

use function str_pad;
use const STR_PAD_LEFT;

final class IdentificationNumber
{

	public static function normalize(string $in): string
	{
		return str_pad($in, 8, '0', STR_PAD_LEFT);
	}

}

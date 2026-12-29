<?php declare(strict_types = 1);

namespace h4kuna\Ares\Ares\Core;

final class SubjectType
{

	public const AS = 121;
	public const VOS = 111;
	public const SRO = 112;
	public const KS = 113;
	public const OSVC = 101;
	public const OS = 706; // obchodní společnost

	public static function isPerson(int $legalForm): bool
	{
		return match ($legalForm) {
			self::OSVC, 105, 107, 424, 425 => true,
			default => false,
		};
	}

}

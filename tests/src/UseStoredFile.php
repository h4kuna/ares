<?php declare(strict_types = 1);

namespace h4kuna\Ares\Tests;

use Exception;
use Nette\Utils\Json;
use Tester\Assert;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function is_string;
use function pathinfo;
use function strtr;
use const PATHINFO_EXTENSION;

trait UseStoredFile
{

	protected function assertFile(
		string $filename,
		mixed $content,
	): void
	{
		$filename = strtr(static::getMask(), ['%file%' => $filename]);
		$extension = pathinfo($filename, PATHINFO_EXTENSION);
		if (is_file($filename) === false) {
			file_put_contents($filename, self::saveContent($content, $extension));
		}

		Assert::same(file_get_contents($filename), self::saveContent($content, $extension));
	}

	protected static function getMask(): string
	{
		return '%file%';
	}

	private static function saveContent(
		mixed $content,
		string $extension,
	): string
	{
		if (is_string($content)) {
			if ($extension === 'json') {
				return Json::encode(Json::decode($content), Json::PRETTY);
			}
			return $content;
		}

		return match ($extension) {
			'json' => Json::encode($content, Json::PRETTY),
			default => throw new Exception('not implemented'),
		};
	}

}

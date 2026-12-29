<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Adis;

use h4kuna\Ares\Adis\StatusBusinessSubjects\Subject;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\CreatableFromArray;
use stdClass;
use function array_filter;
use function array_key_exists;
use function in_array;
use function is_string;
use function rtrim;

/**
 * @implements CreatableFromArray<array{status?: array{'@attributes'?: array{statusCode: string, statusText: string}}, statusSubjektu?: SubjectData|list<SubjectData>}>
 *
 * @phpstan-type SubjectData array{'@attributes': array{typSubjektu: string, dic: string, nespolehlivyPlatce?: string, cisloFu?: string}, adresa?: array<string, mixed>}
 */
final readonly class StatusBusinessSubjectsResponse implements CreatableFromArray
{

	/**
	 * @param list<Subject> $subjects
	 */
	private function __construct(public array $subjects)
	{
	}

	/**
	 * @throws ServerResponseException
	 */
	public static function createFromArray(array $data): static
	{
		$status = $data['status']['@attributes'] ?? null;
		if ($status === null) {
			throw ServerResponseException::brokenXml();
		}

		if ($status['statusCode'] !== '0') {
			throw ServerResponseException::badResponse($status['statusText'], (int) $status['statusCode']);
		}

		$items = $data['statusSubjektu'] ?? [];
		if (array_key_exists('@attributes', $items)) {
			$items = [$items]; // one subject is not wrapped in a list
		}

		/** @var list<SubjectData> $items */
		$subjects = [];
		foreach ($items as $item) {
			$subjects[] = self::createSubject($item);
		}

		return new self($subjects);
	}

	/**
	 * @param SubjectData $item
	 */
	private static function createSubject(array $item): Subject
	{
		$attributes = $item['@attributes'];
		$type = $attributes['typSubjektu'];
		$isVatPayer = in_array($type, ['PLATCE_DPH', 'SKUPINA_DPH'], true);

		$reliable = null;
		if ($isVatPayer) {
			if (array_key_exists('nespolehlivyPlatce', $attributes)) {
				$reliable = $attributes['nespolehlivyPlatce'] !== 'ANO';
			}
		}

		$address = null;
		if (array_key_exists('adresa', $item)) {
			$address = self::createAddress($item['adresa']);
		}

		return new Subject(
			$type !== 'NENALEZEN',
			$type,
			$attributes['dic'],
			$reliable,
			$isVatPayer,
			$attributes['cisloFu'] ?? '',
			$address,
		);
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private static function createAddress(array $data): stdClass
	{
		$address = array_filter($data, is_string(...)); // an empty element is an empty array
		if (array_key_exists('castObce', $address)) {
			$address['castObce'] = rtrim($address['castObce']);
		}

		return (object) $address;
	}

}

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Subject;

use Generator;
use h4kuna\Ares\Api\Adis\AdisEndpoint;
use h4kuna\Ares\Api\Ares\AresEndpoint;
use h4kuna\Ares\Ares\Core\Data;
use h4kuna\Ares\Ares\Sources;
use h4kuna\Ares\Exception\AdisResponseException;
use h4kuna\Ares\Exception\IdentificationNumberNotFoundException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Tool\Batch;
use h4kuna\Ares\Tool\IdentificationNumber;
use function array_key_exists;
use function iterator_to_array;

/**
 * Subject from ARES, its VAT status is verified by ADIS.
 *
 * @phpstan-import-type AresSubject from DataFactory
 */
final readonly class SubjectLoader
{

	private const BATCH = 100; // max identification numbers per request

	public function __construct(
		private AresEndpoint $aresEndpoint,
		private AdisEndpoint $adisEndpoint,
		private DataFactory $dataFactory,
	)
	{
	}

	/**
	 * Invalid and non-existent numbers are skipped.
	 *
	 * @param array<KeyName, string|int> $identificationNumbers
	 * @return Generator<(int&KeyName)|(KeyName&string), Data>
	 *
	 * @template KeyName
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	public function loadMulti(array $identificationNumbers): Generator
	{
		$duplicity = Batch::checkDuplicities($identificationNumbers, IdentificationNumber::normalize(...));

		foreach (Batch::chunk($duplicity, self::BATCH) as $chunk) {
			foreach ($this->loadChunk($chunk) as $data) {
				foreach ($duplicity[$data->in] as $name) {
					yield $name => $data;
				}
			}
		}
	}

	/**
	 * @throws AdisResponseException
	 * @throws IdentificationNumberNotFoundException
	 * @throws ServerResponseException
	 */
	public function load(string $in): Data
	{
		/** @var AresSubject $json */
		$json = $this->aresEndpoint->useEndpoint(Sources::CORE, $in);

		$data = $this->dataFactory->create($json);
		if ($data->tin !== null) {
			try {
				$adis = $this->adisEndpoint->statusBusinessSubject($data->tin);
			} catch (ResultException $e) { // ARES returned an invalid number
				throw AdisResponseException::fromServerException($data, ServerResponseException::fromException($e));
			} catch (ServerResponseException $e) {
				throw AdisResponseException::fromServerException($data, $e);
			}

			$data->setAdis($adis);
		}

		return $data;
	}

	/**
	 * @param array<string> $identificationNumbers
	 * @return list<Data>
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	private function loadChunk(array $identificationNumbers): array
	{
		$response = $this->aresEndpoint->searchEndpoint(Sources::CORE, [
			'ico' => $identificationNumbers,
			'pocet' => self::BATCH,
		]);

		$subjects = [];
		/** @var list<AresSubject> $items */
		$items = $response->ekonomickeSubjekty ?? [];
		foreach ($items as $item) {
			$subjects[] = $this->dataFactory->create($item);
		}

		$this->setAdis($subjects);

		return $subjects;
	}

	/**
	 * The subjects stay unverified when ADIS fails.
	 *
	 * @param list<Data> $subjects
	 */
	private function setAdis(array $subjects): void
	{
		$tin = [];
		foreach ($subjects as $data) {
			if ($data->tin !== null) {
				$tin[$data->in] = $data->tin;
			}
		}

		try {
			$statuses = iterator_to_array($this->adisEndpoint->statusBusinessSubjects($tin));
		} catch (ServerResponseException $e) {
			return;
		}

		foreach ($subjects as $data) {
			if (array_key_exists($data->in, $statuses)) {
				$data->setAdis($statuses[$data->in]);
			}
		}
	}

}

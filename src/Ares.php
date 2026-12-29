<?php declare(strict_types = 1);

namespace h4kuna\Ares;

use Generator;
use h4kuna\Ares\Api\Ares\AresEndpoint;
use h4kuna\Ares\Api\Vies\CheckVatResponse;
use h4kuna\Ares\Ares\Core\Data;
use h4kuna\Ares\Exception\AdisResponseException;
use h4kuna\Ares\Exception\IdentificationNumberNotFoundException;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Subject\SubjectLoader;
use h4kuna\Ares\Vies\ViesEntity;
use stdClass;

class Ares
{

	public function __construct(
		public readonly ApiClient $apiClient,
		private readonly SubjectLoader $subjectLoader,
	)
	{
	}

	public function getAresClient(): AresEndpoint
	{
		return $this->apiClient->ares();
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
	public function loadBasicMulti(array $identificationNumbers): Generator
	{
		return $this->subjectLoader->loadMulti($identificationNumbers);
	}

	/**
	 * @throws AdisResponseException
	 * @throws IdentificationNumberNotFoundException
	 * @throws ServerResponseException
	 */
	public function loadBasic(string $in): Data
	{
		return $this->subjectLoader->load($in);
	}

	/**
	 * @return list<stdClass> empty when the subject has no data box
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	public function loadDataBox(string $in): array
	{
		return $this->apiClient->dataBox()->load($in);
	}

	/**
	 * @throws ServerResponseException
	 */
	public function checkVatVies(string|ViesEntity $viesEntityOrTin): CheckVatResponse
	{
		return $this->apiClient->vies()->checkVat($viesEntityOrTin);
	}

}

<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Adis;

use Generator;
use h4kuna\Ares\Adis\StatusBusinessSubjects\Subject;
use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\HttpApiEndpoint;
use h4kuna\Ares\Tool\Batch;
use h4kuna\Ares\Tool\TaxIdentificationNumber;
use Psr\Http\Message\ResponseInterface;
use function sprintf;

/**
 * @see https://adisspr.mfcr.cz/pmd/dokumentace/webove-sluzby-spolehlivost-platcu
 */
final class AdisEndpoint extends HttpApiEndpoint
{

	private const BATCH = 100; // max tax identification numbers per request

	/**
	 * @var non-empty-string
	 */
	public static string $url = 'https://adisrws.mfcr.cz/adistc/axis2/services/rozhraniCRPDPH.rozhraniCRPDPHSOAP';

	/**
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	public function statusBusinessSubject(string $tin): Subject
	{
		$number = TaxIdentificationNumber::normalize($tin);
		foreach ($this->statusBusinessSubjects([$number => $number]) as $subject) {
			return $subject;
		}

		throw ServerResponseException::badResponse(sprintf('ADIS did not return the subject "%s".', $tin));
	}

	/**
	 * Invalid numbers are skipped.
	 *
	 * @param array<string, string> $tin
	 * @return Generator<string, Subject>
	 *
	 * @throws ServerResponseException
	 */
	public function statusBusinessSubjects(array $tin): Generator
	{
		$duplicity = Batch::checkDuplicities($tin, TaxIdentificationNumber::normalize(...));

		foreach (Batch::chunk($duplicity, self::BATCH) as $chunk) {
			foreach ($this->load($chunk)->subjects as $subject) {
				foreach ($duplicity[$subject->tin] ?? [] as $name) {
					yield $name => $subject;
				}
			}
		}
	}

	/**
	 * @throws ServerResponseException
	 */
	protected function handleErrors(ResponseInterface $response): never
	{
		throw ServerResponseException::badResponse(sprintf('ADIS responded with HTTP status %d.', $response->getStatusCode()), $response->getStatusCode());
	}

	/**
	 * @param array<string> $tin
	 *
	 * @throws ServerResponseException
	 */
	private function load(array $tin): StatusBusinessSubjectsResponse
	{
		$response = $this->sendRequest($this->createXmlPostRequest(self::$url, Envelope::statusNespolehlivySubjektRozsireny(...$tin)));
		if ($response->getStatusCode() !== 200) {
			$this->handleErrors($response);
		}

		return $this->hydrate($response, StatusBusinessSubjectsResponse::class);
	}

}

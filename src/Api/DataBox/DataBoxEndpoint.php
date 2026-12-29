<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\DataBox;

use h4kuna\Ares\Exception\ResultException;
use h4kuna\Ares\Exception\ServerResponseException;
use h4kuna\Ares\Http\HttpApiEndpoint;
use h4kuna\Ares\Tool\Arrays;
use h4kuna\Ares\Tool\IdentificationNumber;
use h4kuna\Ares\Tool\Strings;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use function sprintf;

/**
 * @see https://www.mojedatovaschranka.cz/sds/p/download/sds_webove_sluzby.pdf#view=Fit
 */
final class DataBoxEndpoint extends HttpApiEndpoint
{

	/**
	 * @var non-empty-string
	 */
	public static string $url = 'https://www.mojedatovaschranka.cz/sds/ws/call';

	/**
	 * @return list<stdClass> empty when the subject has no data box
	 *
	 * @throws ResultException
	 * @throws ServerResponseException
	 */
	public function load(string $in): array
	{
		$ico = IdentificationNumber::normalize($in);
		$response = $this->sendRequest($this->createXmlPostRequest(self::$url, <<<XML
		<GetInfoRequest xmlns="http://seznam.gov.cz/ovm/ws/v1">
			<Ico>$ico</Ico>
		</GetInfoRequest>
		XML));
		if ($response->getStatusCode() !== 200) {
			$this->handleErrors($response);
		}

		$data = $this->hydrate($response, stdClass::class);
		if ((array) $data === []) {
			return [];
		}

		// phpcs:disable Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
		if (isset($data->Message)) { // errors are sent with status 200
			throw ResultException::withMessage(Strings::fromMixedStrict($data->Message));
		}

		if (isset($data->Osoba) === false) {
			throw ServerResponseException::badResponse('Unexpected content of the data box response.');
		}

		/** @var stdClass|list<stdClass> $persons */
		$persons = $data->Osoba;

		return Arrays::fromStdClass($persons);
		// phpcs:enable Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
	}

	/**
	 * @throws ServerResponseException
	 */
	protected function handleErrors(ResponseInterface $response): never
	{
		throw ServerResponseException::badResponse(sprintf('Data box service responded with HTTP status %d.', $response->getStatusCode()), $response->getStatusCode());
	}

}

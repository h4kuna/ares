<?php declare(strict_types = 1);

namespace h4kuna\Ares\Http\Hydrator;

use h4kuna\Ares\Exception\ServerResponseException;
use Nette\Utils\Json;
use Nette\Utils\JsonException;
use SimpleXMLElement;
use function simplexml_load_string;

/**
 * Attributes are available under the key "@attributes". A SOAP envelope is replaced by the content of its body.
 */
final class XmlHydrator extends ModelHydrator
{

	private const SOAP_NAMESPACE = 'http://schemas.xmlsoap.org/soap/envelope/';

	protected function toJson(string $body): string
	{
		$xml = @simplexml_load_string($body);
		if ($xml === false) {
			throw ServerResponseException::brokenXml();
		}

		if ($xml->getName() === 'Envelope') {
			$xml = self::soapContent($xml);
		}

		try {
			return Json::encode($xml);
		} catch (JsonException $e) {
			throw ServerResponseException::fromException($e);
		}
	}

	/**
	 * @throws ServerResponseException
	 */
	private static function soapContent(SimpleXMLElement $envelope): SimpleXMLElement
	{
		$body = $envelope->children(self::SOAP_NAMESPACE)->Body; // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
		if ($body instanceof SimpleXMLElement) {
			foreach ($body->children() as $content) {
				return $content;
			}
		}

		throw ServerResponseException::badResponse('Missing content of the SOAP body.');
	}

}

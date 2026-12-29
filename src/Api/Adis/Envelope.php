<?php declare(strict_types = 1);

namespace h4kuna\Ares\Api\Adis;

use h4kuna\Ares\Tool\Strings;
use function array_map;
use function implode;

final class Envelope
{

	public static function statusNespolehlivySubjektRozsireny(string ...$tin): string
	{
		$dic = implode('</roz:dic><roz:dic>', array_map(Strings::escapeXml(...), $tin));

		return <<<XML
		<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:roz="http://adis.mfcr.cz/rozhraniCRPDPH/">
			<soapenv:Header/>
			<soapenv:Body>
				<roz:StatusNespolehlivySubjektRozsirenyRequest>
					<roz:dic>$dic</roz:dic>
				</roz:StatusNespolehlivySubjektRozsirenyRequest>
			</soapenv:Body>
		</soapenv:Envelope>
		XML;
	}

}

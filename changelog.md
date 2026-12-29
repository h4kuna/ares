# v4.0.0

Nová vnitřní struktura: každá služba má vlastní endpoint v `src/Api`, společný HTTP základ je v `src/Http`.

## Týká se mě to?

**Voláš jen metody třídy `h4kuna\Ares\Ares`?** Stačí mít PHP 8.2 a projít [změny chování](#změny-chování). Tyto metody se volají stejně:

- `loadBasic()`, `loadBasicMulti()`, `loadDataBox()`, `checkVatVies()`
- `getAresClient()->useEndpoint()` a `getAresClient()->searchEndpoint()`

Na svém místě zůstaly i třídy `Ares\Core\Data`, `Ares\Core\SubjectType`, `Ares\Sources`, `Adis\StatusBusinessSubjects\Subject`, `Vies\ViesEntity` a všechny výjimky v `Exception\`. Konstruktor `AresFactory` se nezměnil. Serializovaná `Data` z verze 3 jde načíst.

**Používáš vlastnosti `$ares->*ContentProvider`, třídu `Helper` nebo jiné vnitřní třídy?** Pokračuj podle postupu níže.

## Postup

1. Zkontroluj požadavky: PHP 8.2+, `nette/utils` 3.2.11+ nebo 4.0.12+ (starší verze mají [bezpečnostní chybu](https://github.com/nette/utils/security/advisories/GHSA-hccp-p4jh-xqp3)), a pokud používáš Guzzle, tak `guzzlehttp/psr7` 2.0+.
2. Aktualizuj balíček:
   ```sh
   composer require h4kuna/ares:^4.0
   ```
3. Najdi místa k úpravě (cestu `src` změň podle projektu):
   ```sh
   grep -rnE 'Ares\\Exceptions|ContentProvider|getAdis\(|TransportProvider|JsonToDataTransformer|Adis\\Soap|StatusBusinessSubjectsTransformer|getMultiFactory|checkVatNumber|Ares\\(Ares|Adis|DataBox|Vies)\\(Client|Helper)|Helper::|Ares\\(Tool|Http)\\' src
   ```
4. Nahraď je podle [tabulek](#přejmenování).
5. Projdi [změny chování](#změny-chování).
6. Pusť statickou analýzu (například PHPStan). Najde i místa, která `grep` mine, třeba skupinové importy `use h4kuna\Ares\{...}`.

> **Pozůstatky z v2:** výjimky jsou od v3 v namespace `h4kuna\Ares\Exception`. Staré názvy z `h4kuna\Ares\Exceptions` ve v3 ještě fungovaly přes `src/aliases.php`, ten je teď odstraněný. Pokud je v kódu máš, přepiš je, jinak `catch` výjimku bez varování nezachytí.

### Příklady

ADIS:

```php
// v3
$subject = $ares->adisContentProvider->statusBusinessSubject('CZ27082440');
// v4
$subject = $ares->apiClient->adis()->statusBusinessSubject('CZ27082440');
```

Dostupnost služby VIES:

```php
// v3
$status = $ares->viesContentProvider->status();
// v4
$status = $ares->apiClient->vies()->status();
```

Vlastní adresa API:

```php
// v3
h4kuna\Ares\Ares\Helper::$baseUrl = 'https://example.com/rest';
// v4
h4kuna\Ares\Api\Ares\AresUrl::$baseUrl = 'https://example.com/rest';
```

## Změny chování

**ARES**

- **Výpadek se už netváří jako neexistující firma.** `IdentificationNumberNotFoundException` z `loadBasic()` a `useEndpoint()` a `ResultException` ze `searchEndpoint()` a `loadBasicMulti()` teď znamenají jen odmítnutý vstup (400) nebo nenalezený záznam (404). Ostatní chyby, například 401, 403, 429 a 500, vyhodí `ServerResponseException`, stavový kód je v `getCode()`. Pokud `IdentificationNumberNotFoundException` ignoruješ nebo podle ní firmu označuješ jako neexistující, zachytávej zvlášť i `ServerResponseException`.
- `Data::$sources` obsahuje vždy i `Sources::SERVICE_ROS`, `SER_NO_SK_DPH` a `SER_NO_MONITOR`, poslední dvě konstanty jsou nové.

**VIES**

- `checkVatVies()` vrací `Api\Vies\CheckVatResponse` místo `stdClass`. Vlastnosti se jmenují stejně, ale jsou readonly, údaj, který VIES nepošle, je prázdný řetězec a neznámé údaje se zahodí. Uprav kód, který do výsledku zapisuje nebo kontroluje `instanceof stdClass`.
- Pokud dědíš z `Ares` a přepisuješ `checkVatVies()`, změň návratový typ na `CheckVatResponse`. V testech ho vytvoříš přes `CheckVatResponse::createFromArray(['valid' => true])`.
- Chybová odpověď bez popisu chyby a odpověď bez údaje `valid` nebo s nečekaným typem hodnoty vyhodí `ServerResponseException`, dříve se vrátila jako výsledek.

**ADIS**

- Odpověď s jiným stavovým kódem než 200 vyhodí vždy `ServerResponseException`.
- Když ADIS subjekt nevrátí, `statusBusinessSubject()` vyhodí `ServerResponseException`, dříve `LogicException` nebo `TypeError`. V `loadBasic()` se to projeví jako `AdisResponseException`, ze které lze přečíst data z ARES, a `loadBasicMulti()` vrátí data bez ADIS.
- V adrese (`$data->adis->address`) prázdná položka chybí, dříve v ní byl prázdný objekt. Čti ji přes `??`, například `$address->castObce ?? null`.
- Když u plátce chybí údaj o spolehlivosti, je `$data->adis->reliable` `null`, dříve `true`.

**Datové schránky**

- `loadDataBox()` vrátí prázdné pole, když subjekt nemá datovou schránku. Dříve vyhodil `ServerResponseException` se zprávou „No content“. Pokud jsi podle výjimky poznal chybějící schránku, porovnej výsledek s `[]`.
- Odpověď s jiným stavovým kódem než 200 vyhodí vždy `ServerResponseException`. `ResultException` zůstává pro chyby, které služba posílá se stavem 200, například neplatné IČO.

**Ostatní**

- Výchozí Guzzle klient má timeout 5 sekund na spojení a 15 sekund na celý požadavek, dříve neměl žádný. Po vypršení přijde `ServerResponseException`. Hodnoty změníš přes `AresFactory::$connectTimeout` a `AresFactory::$timeout` před vytvořením klienta. Vlastního klienta předaného do konstruktoru se to netýká.
- `(string) $data` neescapuje diakritiku a lomítka (`Nette\Utils\Json`), po dekódování je obsah stejný. Neplatné UTF-8 vyhodí `Nette\Utils\JsonException`, dříve vrátilo prázdný řetězec. `json_encode($data)` se nezměnil.
- `searchEndpoint()` s parametry, které nejde převést do JSON, vyhodí `Exception\LogicException` místo `Nette\Utils\JsonException`.
- Když ARES nepošle žádnou adresu, jsou její vlastnosti v `Data` `null` a jsou i v `toArray()` a JSON. Dříve zůstaly neinicializované a jejich čtení skončilo chybou.
- `ServerResponseException::getCode()` vrací zadaný kód i tehdy, když má výjimka předchozí výjimku. Dříve ho přepsal kód předchozí výjimky.
- Formát IČO a DIČ se kontroluje ještě před odesláním požadavku, mezery na začátku a na konci se odstraní. IČO musí mít 1 až 8 číslic, DIČ kód země a 1 až 18 písmen nebo číslic (samotné číslice dostanou `CZ`). Neplatné IČO vyhodí `IdentificationNumberNotFoundException` z `loadBasic()` a `useEndpoint()`, z `loadDataBox()` `ResultException`. Neplatné DIČ vyhodí `ResultException` z `adis()->statusBusinessSubject()`, dříve ho ADIS vrátil jako neexistující subjekt.
- `loadBasicMulti()` a `adis()->statusBusinessSubjects()` čísla v neplatném formátu přeskočí a načtou zbytek, ve výsledku chybí jejich klíč stejně jako u neexistujícího subjektu. Dříve kvůli jednomu neplatnému IČO vyhodil `ResultException` celý `loadBasicMulti()`.
- `loadDataBox()` doplní IČO nulami na 8 číslic jako ostatní metody.
- Neplatné datum v odpovědi ARES vyhodí `ServerResponseException`, dříve výjimku přímo z PHP.

## Přejmenování

Názvy jsou bez společného prefixu `h4kuna\Ares\`.

### Třída `Ares` a `AresFactory`

| v3 | v4 |
|----|----|
| `$ares->adisContentProvider`, `$ares->getAdis()` | `$ares->apiClient->adis()` |
| `$ares->dataBoxContentProvider` | `$ares->apiClient->dataBox()` |
| `$ares->viesContentProvider` | `$ares->apiClient->vies()` |
| `$ares->aresContentProvider->load()` | `$ares->loadBasic()` |
| `$ares->aresContentProvider->loadByIdentificationNumbers()` | `$ares->loadBasicMulti()` |
| `$ares->aresContentProvider->getClient()` | `$ares->getAresClient()` |
| `new Ares($ares, $dataBox, $adis, $vies)` | `new Ares($apiClient, $subjectLoader)`, nebo raději `AresFactory::create()` |
| `AresFactory::createTransportProvider()` | `AresFactory::createApiClient()` |
| `AresFactory::createAdisContentProvider()`, `getMultiFactory()` (protected) | bez náhrady, vlastního klienta a továrny předej do konstruktoru |

### Služby

| v3 | v4 |
|----|----|
| `Ares\Client` | `Api\Ares\AresEndpoint` (nově final) |
| `Ares\Core\ContentProvider` | `Subject\SubjectLoader` |
| `Ares\Core\JsonToDataTransformer::transform()` | `Subject\DataFactory::create()` (nově final) |
| `Adis\Client`, `Adis\ContentProvider` | `Api\Adis\AdisEndpoint` |
| `Adis\Soap\Envelope::statusNespolehlivySubjektRozsireny()` | `Api\Adis\Envelope::statusNespolehlivySubjektRozsireny()` |
| `Adis\Soap\Envelope`, ostatní metody | bez náhrady, knihovna je nepoužívala |
| `Adis\StatusBusinessSubjects\StatusBusinessSubjectsTransformer` | `Api\Adis\StatusBusinessSubjectsResponse` |
| `DataBox\Client`, `DataBox\ContentProvider` | `Api\DataBox\DataBoxEndpoint` (nově final) |
| `Vies\Client`, `Vies\ContentProvider` | `Api\Vies\ViesEndpoint` |
| `Vies\Client::checkVatNumber()` | `Api\Vies\ViesEndpoint::checkVat()` |
| `Adis\Client::$url`, `DataBox\Client::$url`, `Vies\Client::$url` | `$url` na příslušném endpointu |

### `Ares\Helper`

| v3 | v4 |
|----|----|
| `$baseUrl`, `$endpoints` | `Api\Ares\AresUrl::$baseUrl`, `$endpoints` |
| `prepareUrl()` | `Api\Ares\AresUrl::forIdentificationNumber()` |
| `prepareUrlSearch()` | `Api\Ares\AresUrl::forSearch()` |
| `endpointExists()` | `Api\Ares\AresUrl::exists()` |
| `parseAddress()` | `Subject\AddressParser::parse()` |
| `houseNumber()` | `Subject\AddressParser::houseNumber()` |
| `isPerson()` | `Ares\Core\SubjectType::isPerson()` |
| `normalizeIN()` | `Tool\IdentificationNumber::normalize()` |
| `normalizeTIN()` | `Tool\TaxIdentificationNumber::normalize()` |
| `services()` | bez náhrady, výsledek je v `Data::$sources` |

### HTTP a nástroje

| v3 | v4 |
|----|----|
| `Http\TransportProvider` | `Http\HttpApiEndpoint` (předek endpointů) a `Http\RequestBuilder` |
| `Tool\Xml::toJson()` | `Http\Hydrator\XmlHydrator` |
| `Http\HttpFactory` | `GuzzleHttp\Psr7\HttpFactory` |
| `Tool\Integer` | bez náhrady |

# v3.0.0

- podpora nového API ARES2
- v [bin](./bin) jsou spustitelné ukázky, jak se dostat na číselníky a jak na ostatní endpointy
- pro IČO je vyžadován formát \d{8}, pokud je kratší, knihovna sama doplní nuly zleva
- očekávám že se změní url API, pro tento případ je připravená `public static h4kuna\Ares\Ares\Helper::$baseUrl`, kterou
  lze nahradit, bez nutnosti vyčkávat na nový release
- podobně lze doplnit nebo upravit url adresy endpointů
- php 8.0+

### Třidy

- h4kuna\Ares\Ares
    - metoda `loadBasic()` stále vrací [Data](./src/Ares/Core/Data.php)
    - metoda `loadBasicMulti()`
        - nově vrací Generator nikoliv pole
        - vrací jen existující záznamy, třída Error byla smazána, nemá náhradu
        - počet IČO není omezen, interně se rozdělí na dávky po 100, záznamech a ještě před tím se odeberou duplicity,
          při iteraci duplicity zůstanou, jen objekty budou mít stejné reference
        - bylo zachováno pojmenování, vstupem je `['foo' => 123456]`, název `foo` bude jako klíč při iteraci


- h4kuna\Ares\Ares\Core\Data
    - zmizela metoda `psu()` bez náhrady, podobné informace jsou ve vlastnosti `$sources`
    - zmizela metoda `isGroupVat()`, skupinové DPH nelze zjistit. Co se týče správnosti
      DIČ, [chystá se náprava](https://github.com/h4kuna/ares/issues/30#issuecomment-1719170527)
    - odstraněné vlastnosti `$court`, `$file_number`, `$court_all` jsou dostupné na jiném
      endpointu, `Sources::SERVICE_VR`
    - ~~DIČ je nově bez prefixu `CZ`~~, vlastnost `$tin` z důvodu zpětné kompatibility, prefix nese, ~~nová
      vlastnost `$vat_id` prefix nemá~~, vlastnost jsem odebral, `CZ` opět přidali
    - ~~vlastnost `$created` je podle mě momentálně rozbitá,
      pro [Alzu](https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ekonomicke-subjekty/27082440) datumVzniku
      vrací `2023-09-04`, v registru ekonomických subjektů
      vrací [2003-08-26](https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ekonomicke-subjekty-res/27082440) (
      nahlášeno)~~ (opraveno)
    - byl změněn namespace pro `h4kuna\Ares\Basic\Data`, ale `aliases.php` zajistí zpětnou
      kompatibilitu a bude hlásit aby jste si třídu přejmnovali, nicméně stará třída bude fungovat
    - už není možnost do metody `toArray()` předat vlastní pole pro úpravu mapování
    - přidané vlastnosti `$country` a `$country_code`

- h4kuna\Ares\Exceptions\ConnectionException
    - nastavena jako deprecated, zpětně funkční
    - nahrazena h4kuna\Ares\Exceptions\ServerResponseException

### Závěrem

`Ares::loadBasic()` pokud si pohlídáte s jakými vlastnostmi pracujete a nebudou tam ty smazané, tak je to zpětně
kompatibilní. Vstup je zpětně kompatibilní.

`Ares::loadBasicMulti()` je potřeba vzít v potaz že to je zpětně nekompatibilní a nově se vrací Generator. Vstup je
zpětně kompatibilní.

Přidal jsem ADIS, služba která ověří zda se jedná o plátce DPH, identifikovanou osobu nebo neplátce DPH. U plátce vrátí,
zda se jedná o spolehlivého plátce DPH. Ukázka je v [bin/adis](./bin/adis).

### Chování validace pomocí ADIS

Třída [Data](./src/Ares/Core/Data.php) a třída vyplněná pomocí [ADIS](./src/Adis/StatusBusinessSubjects/Subject.php).

|                                     | ARES      | ADIS <br> Data::$adis::$exists | Data::$vat_payer | Data::$tin | Spolehlivý plátce DPH <br> Data::$adis::$reliable |
|-------------------------------------|-----------|--------------------------------|------------------|------------|---------------------------------------------------|
| Plátce DPH                          | vrací DIČ | true                           | true             | vyplněno   | true/false                                        |
| Skupinové DPH / již není plátce DPH | vrátí DIČ | false                          | null *           | null       | null                                              |
| Identifikovaná osoba                | vrátí DIČ | true                           | false            | vyplněno   | null                                              |
| Neplátce                            | null      | null                           | false            | null       | null                                              |

> \* Nelze určit, zda se jedná o Skupinové DPH nebo společnost již není plátce DPH

# v2.0.0

- remove support php < 7.4
- serialized date use RFC3339 instead of ISO8601, because ISO is deprecated by php
- removed method Ares::getData()
- update phpstan
- properties Data::$created and Data::$dissolved use \DateTimeImmutable instead of \DateTime
- PSR-7, PSR-17 and PSR-18 ready
- remove dependency on guzzlehttp/guzzle
- prepared AresFactory::create() for instance Ares class
- Data::$tin is null if value is Skupinove_DPH

# v1.4.0

- remove support php < 7.1
- exceptions move to files -> one class is one file and change namespace

# v1.3.0

- remove support for php 5.5
- add Factory provide new instances Guzzle, Data, DataProvider

# v1.2.0

- interface IData was removed
- change data keys:
    - person -> is_person
    - add house_number
    - add city_post
    - add city_district
- all data keys are visible every time (court, file_number)
- class Data extends Messenger
- class Data suggest property

# v1.1.3

- method Ares::loadData throw IdentificationNumberNotFoundException if find nothing
- rename InNotFoundExceptions -> IdentificationNumberNotFoundException
- rename vat_pay -> vat_payer and interface IData
- try download exists item if is faild try download item with non-exists parameter

# v1.1.2

- method Ares::loadData throw InNotFoundExceptions if find nothing
- attribute vat_pay in Data is bool instanceof empty string and string 1
- attribute created in Data is Datetime instanceof ISO date
- API of Ares class and return values are same
- rewritten internal API for better extension

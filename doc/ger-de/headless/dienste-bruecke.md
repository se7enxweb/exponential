# Die Dienste-Brücke: ezjscore-Serverfunktionen auf dem Vertrag

**Was das ist.** Eine Exponential-Installation beantwortet rund 1.250 ezjscore-Serverfunktionen unter
`/ezjscore/call/<section>::<method>`: die 1.160 deklarierten Dienste von expservices (Knoten, Objekte, Klassen,
Benutzer, Suche, Tags, URL-Aliase, Versionen, Commerce, Community ...) und die von ezjscore, ezoe, eztags,
ezstarrating, expai und anderen Erweiterungen. Die Dienste-Brücke bringt die Funktionen, die eine Website freigibt, als
typisierte Operationen des Bereichs `services` auf den API-Vertrag ([Funktionsbereiche](funktionsbereiche.md)): eine
REST-Route, ein GraphQL-Feld, ein Pfad im OpenAPI-Dokument, Typen in der SDL, ein Teil des Schema-Hashes. Generierte
Clients bekommen sie wie jede andere Operation.

**Standardmäßig ist nichts freigegeben, und es gibt keinen allgemeinen Aufruf.** Eine Funktion wird nur dann zu einer
Operation, wenn alles davon gilt:

1. der Bereich `services` ist eingeschaltet (`rest.ini [ApiOperationSettings] EnabledSetList[]=services`),
2. `rest.ini [EzjscoreBridgeSettings] ExposedFunctionList[]` nennt sie,
3. die Inventur stuft sie als **headless-useful** ein (nie ui-only, unsafe oder dead), und
4. ihre Eingabe ist bekannt: eine expservices-Deklaration, oder `#[expApiFunction]` / `@api-input` bei jeder anderen
   Funktion.

Es gibt keine Operation, die einen Funktionsnamen entgegennimmt: Jede freigegebene Funktion ist eine eigene Operation
mit eigenem Eingabe-Schema, eigener Richtlinie und eigenem Scope.

## Inhalt

- [Die Inventur](#die-inventur)
- [Die Brücke einschalten](#die-brücke-einschalten)
- [Wie eine freigegebene Funktion aussieht](#wie-eine-freigegebene-funktion-aussieht)
- [Berechtigungen](#berechtigungen)
- [Änderungen](#änderungen)
- [Typisierte Antworten](#typisierte-antworten)
- [Den Vertrag anderer Funktionen deklarieren](#den-vertrag-anderer-funktionen-deklarieren)
- [Die Start-Freigabeliste](#die-start-freigabeliste)
- [Fehler](#fehler)
- [Einstellungen](#einstellungen)
- [Tests und Nachweis](#tests-und-nachweis)
- [Verwandte Seiten](#verwandte-seiten)

## Die Inventur

```bash
./console exp:api:ezjscore:inventory --siteaccess=site            # Anzahlen je Abschnitt und Klasse
./console exp:api:ezjscore:inventory --format=md --output=var/tmp/ezjscore.md
./console exp:api:ezjscore:inventory --category=unsafe --format=json
./console exp:api:ezjscore:inventory --allowlist --reads          # rest.ini-Zeilen der nützlichen Lesefunktionen
./console exp:api:ezjscore:inventory --fail-on=dead               # Exit-Code 1, wenn eine deklarierte Funktion fehlt (CI)
```

Sie liest jeden Block `[ezjscServer_<section>]` der für den Siteaccess wirksamen `ezjscore.ini` und ordnet jede
Funktion mit Begründung genau einer Kategorie zu:

| Kategorie | Bedeutung | Beispiele für Begründungen |
|---|---|---|
| `headless-useful` | ein Datenlesezugriff oder eine Aktion mit klarer Ein- und Ausgabe | "declared read with access content/read" |
| `ui-only` | antwortet mit HTML, einem Template, JavaScript oder CSS, oder hilft einem Admin-Widget | eine Template-Funktion, `eZTemplate::factory`, der ezjscore-Packer |
| `unsafe` | Debug- oder Konfigurationsinterna, Dateisystem- oder Programmzugriff, eine Änderung ohne Rechte- oder Formular-Token-Prüfung, eine Änderung, die Anonymen offensteht | `expdebug`, `expini` (INI-Werte können Geheimnisse enthalten), `shell_exec`, `file_put_contents` |
| `dead` | die Klasse oder die Methode fehlt | ein deklarierter Dienst, dessen Methode entfernt wurde |

expservices-Funktionen werden aus ihren Deklarationen gelesen (`summary`, `access`, `write`, `args`, `returns` und
die optionalen `post` und `output`), die übrigen aus ihrem Code. Pflichtargumente und POST-Felder werden aus dem Code
abgelesen: `self::arg( $args, 0, 'int' )` ohne Standardwert ist ein Pflichtargument, `self::post( 'name', 'string' )`
ein Pflicht-POST-Feld; ein Helfer, der `$args` erhält, wird mitgelesen.

Die Einstufung liest Code; sie ist daher ein starker Hinweis, kein Beweis. Deshalb braucht die Brücke beides: Die
Freigabeliste sagt, was die Website will, die Inventur sagt, was nie hinausgehen darf.

**Anzahlen auf der vollständigen Installation (alle mitgelieferten Erweiterungen, 2026-12-04):**

| Siteaccess | Funktionen | headless-useful | ui-only | unsafe | dead |
|---|---|---|---|---|---|
| site | 1.247 | 1.157 | 28 | 62 | 0 |
| admin (auch die Funktionen von expai) | 1.338 | 1.245 | 31 | 62 | 0 |

Unsicher sind die Debug-Leiste (32), `expini` (10), `exprad` (7), `expdebug` (6), `expvelocity` (5) und einzelne
Funktionen, die Dateien anfassen (`ezajaxuploader::preview`) oder ohne Prüfung schreiben (`ezautosave::saveDraft`).

## Die Brücke einschalten

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=services
```

Die `rest.ini` des Kernels registriert den Anbieter bereits (`ProviderList[]=expApiEzjscoreBridge`) und bringt eine
Start-Freigabeliste mit ([unten](#die-start-freigabeliste)). Um weniger Funktionen freizugeben, die Liste leeren und
die eigenen nennen:

```ini
[EzjscoreBridgeSettings]
ExposedFunctionList[]
ExposedFunctionList[]=expnode::get
ExposedFunctionList[]=expnode::children
ExposedFunctionList[]=expsearch::search
```

Eine freigegebene Funktion, die die Inventur nicht als headless-useful einstuft oder deren Eingabe unbekannt ist,
wird weggelassen, mit einer Warnung im Protokoll der Website, die den Grund nennt (`expini::get: unsafe
(configuration internals ...), never exposed`).

## Wie eine freigegebene Funktion aussieht

`expnode::children` (deklariert `args: node_id int, sort string, order string, limit int, offset int, filter json`):

| | |
|---|---|
| Operation | `services.expnode.children` |
| REST | `GET /api/content/v1/services/expnode/children?nodeId=2&limit=10` |
| GraphQL | `servicesExpnodeChildren(nodeId: Int!, sort: String, order: String, limit: Int, offset: Int, filter: String): ServicesExpnodeChildrenResult!` |
| Eingabe | die deklarierten Argumente in Camel Case, in ihrer Reihenfolge; `nodeId` ist Pflicht, weil der Code es ohne Standardwert liest; `filter` (JSON) als JSON-Text in einem Query-Parameter |
| Antwort | `{ "data": [ServicesNode ...], "meta": { "total", "offset", "limit", "count", "has_more" } }` |
| Richtlinie | das `access` der Deklaration: `content/read` |
| Schlüssel-Scope | `read` (eine Änderung: `edit`) |

```bash
curl -s 'https://www.example.com/api/content/v1/services/expnode/children?nodeId=2&limit=2'
```

```graphql
{
  servicesExpnodeChildren(nodeId: 2, limit: 2) {
    data { node_id name class url_alias }
    meta { total has_more }
  }
}
```

Die Namen folgen festen Regeln: Die Operation heißt `services.<section>.<Methode in Camel Case>`, der Pfad
`/services/<section>/<Methode in Kebab Case>`, das Feld `services<Section><Method>`. Die Eigenschaften der Ausgabe
heißen wie in der Funktion (`node_id`), die der Eingabe in Camel Case (`nodeId`).

## Berechtigungen

Ein Aufruf durchläuft vier Prüfungen in dieser Reihenfolge:

1. **Die Richtlinie der Operation**: die `access`-Deklaration von expservices (`public`, `user` oder
   `module/function`), oder `ezjscore/call` für eine Funktion eines Blocks mit `Functions[]`. Eine Operation wird nur
   aufgeführt, wer diese Prüfung besteht.
2. **Das Modell von ezjscore selbst**: Der Router (`ezjscServerRouter`) prüft die `Functions[]` des Blocks gegen die
   `ezjscore/call`-Richtlinien des Benutzers mit der Einschränkung `FunctionList` (und `PermissionPrFunction`,
   `RequirePolicy`), wie bei einem Aufruf von `/ezjscore/call`.
3. **Der Scope des API-Schlüssels**: `read` für einen Lesezugriff, `edit` für eine Änderung (`graphql:read` und
   `graphql:write` zählen als diese).
4. **Die eigenen Prüfungen der Funktion**: `guard()` von expservices (Anmeldung, Richtlinie mit ihren
   Einschränkungen), Knotenrechte (`canRead`, `canEdit`) und was die Funktion sonst prüft.

## Änderungen

Eine Änderung (`write => true`) ist eine `POST`-Operation und eine GraphQL-Mutation. Sie braucht einen POST und
entweder das Formular-Token einer Sitzung oder eine Anfrage, die per Header angemeldet ist: ein API-Schlüssel oder
ein OAuth-Token. Die Brücke teilt expservices mit, wenn die Anfrage per Header angemeldet ist; dann wird kein
Formular-Token verlangt, denn ein Browser kann eine solche Anfrage nicht von sich aus senden, es gibt also nichts zu
fälschen. Jede Änderung wird im Audit festgehalten wie bei einem Aufruf über ezjscore.

Die POST-Felder einer Änderung stammen aus ihrer Deklaration (`'post' => array( 'name' => 'string' )`) oder werden aus
ihrem Code abgelesen (`self::post( 'name', 'string' )`). Eine Änderung, deren Zusammenfassung POST-Felder erwähnt, die
aber weder welche deklariert noch für die Prüfung sichtbar liest, wird weggelassen.

## Typisierte Antworten

Die Antwort einer expservices-Funktion ist ihr Umschlag ohne `ok`: `{ "data": ..., "meta": {...} }`. `data` ist
typisiert, wenn die Deklaration `'output'` hat oder `expApiEzjscoreSchemas::OUTPUTS` die Funktion aufführt; sonst ist
es der Skalar `JSONValue` (beliebiges JSON), bis jemand es typisiert. Die ersten typisierten, gegen echte Antworten
auf einer Sandbox geprüft: `expnode::get`, `parent`, `children`, `subtree`, `find`, `hidden`, `siblings`, `path`,
`locations` und `expsearch::search` (data `ServicesNode` oder eine Liste davon). Komponenten: `ServicesNode`,
`ServicesObject`, `ServicesMeta`, `ServicesCount`.

Um eine Funktion zu typisieren, ihrer Deklaration `'output'` hinzufügen:

```php
'get' => array( 'summary' => 'A node with its object', 'access' => array( 'content', 'read' ), 'write' => false,
                'args' => array( 'node_id' => 'int' ), 'returns' => 'node',
                'output' => array( '$ref' => '#/components/schemas/ServicesNode' ) ),
```

Beim Typisieren die Website mit `rest.ini [ApiOperationSettings] ValidateAnswers=enabled` betreiben: Eine Antwort
außerhalb ihres Schemas wird dann mit 500 `contract_violation` abgelehnt, und das Protokoll nennt das Feld.

## Den Vertrag anderer Funktionen deklarieren

Eine Funktion, die kein expservices-Dienst ist, deklariert Ein- und Ausgabe mit dem Attribut `expApiFunction`
(PHP 8):

```php
#[expApiFunction( summary: 'The rating of a node.',
                  input: array( 'type' => 'object', 'required' => array( 'nodeId' ),
                                'properties' => array( 'nodeId' => array( 'type' => 'integer' ) ) ),
                  output: array( 'type' => 'object', 'required' => array( 'average' ),
                                 'properties' => array( 'average' => array( 'type' => 'number' ) ) ) )]
public static function rating( $args ) { ... }
```

oder mit Docblock-Tags (für Code, der auf älterem PHP laufen muss):

```php
/**
 * @api-summary The rating of a node.
 * @api-input {"type": "object", "required": ["nodeId"], "properties": {"nodeId": {"type": "integer"}}}
 * @api-output {"type": "object", "required": ["average"], "properties": {"average": {"type": "number"}}}
 */
```

Die Eigenschaften der Eingabe sind die Positionsargumente der Funktion, in ihrer Reihenfolge. `@api-write` (oder
`write: true`) macht sie zu einer Mutation. Ihre Antwort wird unverändert weitergegeben (ohne Umschlag).

## Die Start-Freigabeliste

`rest.ini` wird mit 627 Funktionen ausgeliefert: die als headless-useful eingestuften **Lesefunktionen** der
expservices-Bereiche, erzeugt mit `exp:api:ezjscore:inventory --allowlist --reads` auf der vollständigen Installation,
ohne die Verwaltungsinterna (`expsessionadmin`, `expsession`, `expcache`, `expcronjob`, `expextension`, `exppackage`,
`expsystem`, `expaudit`, `expworkflow`, der Katalog `expservices`). Nach Bereich: expnode 33, expuser 32, expobject 25,
expclass 25, exptags 21, explayout 21, exporder 20, expurlalias 18, expproduct 18, expversion 17, expimage 17,
expstats 16, expattribute 16, expsearch 15, expfile 15 und die übrigen Inhalts-, Benutzer-, Commerce-, Community-
und Medienbereiche. Änderungen gibt jede Website selbst frei. Der Bereich selbst bleibt aus, bis eine Website ihn
einschaltet.

### Was die Standardliste weglässt

Die Operationen der Funktionsbereiche liefern Inhaltsfelder nach der Datenschutzregel von graphql.ini (verborgene
Felder, E-Mail-Adressen nur für angemeldete Anfragen); eine überbrückte Funktion liefert, was ihr Dienst zurückgibt.
Deshalb fehlen 72 Lesefunktionen in der ausgelieferten Liste: jede, die Werte von Inhaltsfeldern liefert (Attributwerte,
Data Maps, Versionsvergleiche, Übersetzungen, Produktfelder, Informationssammlungen), und jede, die Daten anderer
Benutzer liefert (Benutzer-Suchen, -Listen, -Profile, Anmeldestatus, Rollen, Gruppenmitglieder, Abonnenten, Kunden,
fremde Einstellungen, Warenkörbe und Merklisten). **Eine Site, die eine Funktion zu `ExposedFunctionList[]` hinzufügt,
übernimmt die Verantwortung dafür, was sie liefert.**

### Eine Funktion, die ein Funktionsbereich ersetzt

Erledigt ein Funktionsbereich die Arbeit überbrückter Funktionen mit einer eigenen typisierten Operation, wird die
überbrückte Funktion als veraltet markiert, nie auf einmal entfernt. `[EzjscoreBridgeSettings]
SupersededFunctionList[<section>::<method>]=<Operations-ID>` behält ihre Operation und markiert sie als veraltet mit
der Operation, die stattdessen zu verwenden ist (`"deprecated": true` im OpenAPI-Dokument,
`@deprecated(reason: "Use the operation contentclasses.get instead.")` im SDL), so bricht kein Client, und die
Vertragsprüfung lässt ein späteres Release sie entfernen. Die ausgelieferte Liste markiert 25 Funktionen von
`expclass` und `expclassgroup` zugunsten des Bereichs [`contentclasses`](inhaltsklassen.md) als veraltet;
`expclass::drafts` und die Änderungen des Klasseneditors haben noch keinen Ersatz und stehen nicht darin, ebenso wenig
`expattribute::dataTypes` (offen für alle Angemeldeten, ein anderes Publikum). Außerdem markiert sie
`expusergroup::rolesOf` zugunsten des Bereichs [`users`](benutzer.md) (`users.groups`) als veraltet; die anderen
`expuser`- und `expusergroup`-Lesefunktionen der Freigabeliste sind offen für alle Angemeldeten und bleiben, wie sie
sind.

## Fehler

Die Fehler aus [Funktionsbereiche](funktionsbereiche.md#fehler), dazu:

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | `ezjscore/call` erlaubt die Funktion diesem Benutzer nicht |
| 404 | `services_disabled` | `expservices.ini [Services] Enabled` ist aus |
| 4xx | der des Dienstes | der Dienst hat abgelehnt (Code und Grund seiner `expServiceException`: 400, 401, 403, 404, 409, 422) |

## Einstellungen

```ini
# rest.ini
[ApiOperationSettings]
ProviderList[]=expApiEzjscoreBridge
EnabledSetList[]=services          # standardmäßig aus

[EzjscoreBridgeSettings]
ExposedFunctionList[]=<section>::<method>
SupersededFunctionList[<section>::<method>]=<Operations-ID>   # veraltet zugunsten der Operation eines Funktionsbereichs
```

## Tests und Nachweis

- `tests/tests/kernel/classes/api/expApiEzjscoreBridgeTest.php` (ohne Datenbank): jede Kategorie an Test-Funktionen,
  aus dem Code abgelesene Argumente und POST-Felder (auch über einen Helfer), Deklaration per Attribut und Docblock,
  nur freigegebene nützliche Funktionen mit bekannter Eingabe werden zu Operationen (mit dem Grund für jede
  weggelassene), aus Deklarationen typisierte Beschreibungen, ein Aufruf mit den Prüfungen des Dienstes (POST,
  Header-Anmeldung, abgebildete Ablehnungen), die typisierten Komponenten.
- Sandbox (das offizielle Container-Image auf SQLite, alle mitgelieferten Erweiterungen): die Anzahlen oben; mit
  eingeschaltetem Bereich hatte das OpenAPI-Dokument 699 `services`-Pfade (627, seit die Standardliste Feldwerte und Daten anderer Benutzer weglässt) und ist gültiges OpenAPI 3.1; die SDL hat 699
  Felder; Lesezugriffe über REST und GraphQL beantwortet; die zehn typisierten Funktionen mit `ValidateAnswers=enabled`
  gegen echte Antworten geprüft; eine Änderung anonym abgelehnt (401) und mit einem Admin-Schlüssel über REST und
  GraphQL ausgeführt; `expini::get` und `exp::core` freigegeben und trotzdem nicht ausgeliefert.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
- [Authentifizierung](authentifizierung.md)
- Die Dienste selbst: `doc/ger-de/funktionen/6.0/entfernte-dienste-expservices.md`

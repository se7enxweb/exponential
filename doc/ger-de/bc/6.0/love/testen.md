# Testen

Jede LoveStack-Funktion in Exponential ist durch PHPUnit-Tests in `tests/tests/` abgedeckt, die mit der Funktion
geschrieben wurden. Diese Seite führt sie pro Funktion auf und sagt, wie Sie sie ausführen.

## So führen Sie sie aus

Jede Testdatei läuft für sich:

```sh
php vendor/bin/phpunit tests/tests/lib/ezutils/eZURIBuildTest.php
```

Die meisten brauchen keine Datenbank. Die wenigen, die eine brauchen, sind unten als *live* markiert: Sie gehören zur
PHPUnit-Gruppe `database`, laufen auf der Installation, auf der die Tests laufen, innerhalb einer Transaktion, die
zurückgerollt wird, und werden übersprungen, wenn es keine Installation gibt:

```sh
php vendor/bin/phpunit --group database tests/tests/kernel/content/eZAuditLocationTest.php
```

Die Installation ist der Siteaccess aus `EXP_TEST_SITEACCESS`, sonst `DefaultAccess`. Tests schreiben nur in eine
Datenbank, deren Name `test` als Wort enthält (`site_test`, nicht `latest`): Ist die Datenbank des Siteaccess keine
solche, laufen sie auf einer Wegwerf-Datenbank `exp_test_*` (Kernel-Schema und saubere Daten), die am Ende gelöscht
wird. Angelegt wird sie auf dem Server aus `EXP_TEST_DB_HOST` (und `EXP_TEST_DB_PORT`) oder `EXP_TEST_DB_SOCKET` mit dem
Konto aus `EXP_TEST_DB_USER`/`EXP_TEST_DB_PASSWORD`, das CREATE und DROP auf `exp\_test\_%` braucht. Wegwerf-Datenbanken entstehen
auf MySQL oder MariaDB: Eine Site auf PostgreSQL oder SQLite setzt `EXP_TEST_DB_IMPLEMENTATION=ezmysqli` mit dem
`EXP_TEST_DB_*`-Konto eines MySQL- oder MariaDB-Servers. `EXP_TEST_KEEP_DATABASES=1`
behält sie und listet sie in `var/log/test-databases.log`. Ohne ein solches Konto werden die Tests übersprungen, und die
Meldung nennt den Siteaccess, die Datenbank und den Grund. Die Testklassen auf `ezpDatabaseTestCase` bekommen immer eine
eigene Wegwerf-Datenbank. `tests/runtests.php --db-per-test --dsn=…` leert nur eine Datenbank mit `test`, `tests` oder
`testdb` als Wort des Namens (`testdb`, nicht `expdemolatest`).

### Nur Datenbanken, die der Testlauf übergibt

Ein Testlauf öffnet keine Datenbank, die er nicht übergeben hat, und auch kein Befehl, den ein Test startet: Ein Skript
aus `bin/php` liest die Einstellungen der Installation und würde sonst auf der Live-Datenbank arbeiten.
`tests/bootstrap.php` setzt `EXP_TEST_RUN`; der Kernel lehnt dann eine Verbindung ab, wenn nicht beides gilt
(`expTestRunDatabase`):

- **Der Lauf nennt den Server**, mit Host und Port oder mit dem Socket: `--dsn` von `tests/runtests.php`,
  `EXP_TEST_DB_HOST` und `EXP_TEST_DB_PORT` oder `EXP_TEST_DB_SOCKET`, oder die Variable der Datenbank
  (`EXP_TEST_MONGO_URI`, `EXP_TEST_SQLSERVER_HOST` ...). Ein Benutzer, ein Port oder `EXP_TEST_SITEACCESS` allein nennt
  keinen. Die Adresse wird so verglichen, wie sie geschrieben ist: `localhost` (bei MySQL der Socket) ist nicht
  `127.0.0.1`.
- **Die Datenbank hat einen Testnamen**: `test`, `tests`, `testdb`, `exptest` oder `dfstest` als Wort darin. Bei Oracle
  hat ihn der Benutzer. Die Live-Jobs verwenden einige andere Namen (`expTestDatabaseGuard::NAMES`). Sie gelten nicht auf
  einem Server, den die Einstellungen der Installation nennen, und nicht auf dem lokalen MySQL-Standardserver, wo eine
  Site installiert ist. Eine neue Testdatenbank bekommt einen Testnamen und keinen Eintrag dort.

```sh
EXP_TEST_DB_HOST=127.0.0.1 EXP_TEST_DB_USER=tester EXP_TEST_DB_PASSWORD=... \
  php vendor/bin/phpunit --group database tests/tests/kernel/content/eZAuditLocationTest.php
```

Auch eine Verbindung, die zu einem zweiten Server führen kann, wird abgelehnt: `hostaddr` oder `service` von
PostgreSQL, ein Failover-Partner von SQL Server, ein Datenquellenname (`DSN=`) von ODBC und die Variablen `PGHOSTADDR`,
`PGSERVICE`, `TDSHOST` und `TDSPORT`, die die Client-Bibliotheken selbst lesen.

Eine Datenbankdatei (SQLite, DuckDB) darf in `var/tmp` der Installation oder im Verzeichnis des Systems für temporäre
Dateien liegen, sonst außerhalb der Installation mit einem Testnamen. Auch in `var/datatable`, wo externe
Datenverbindungen ihre Dateien lesen, braucht sie einen Testnamen. Der Rest der Installation wird abgelehnt, ebenso
eine Datei, die ihre Einstellungen nennen, auch in `var/tmp`. Die Einstellungen werden aus den Dateien in
`settings/override`, `settings/siteaccess` und den Extensions gelesen; ein Name, den ein Programm berechnet, wird nicht
gesehen. Legen Sie deshalb keine Datenbank einer Site in `var/tmp` ab.

Eine Installation, die nur für Tests da ist, darf ihre Datenbankdatei überall haben: Der Lauf übergibt genau diese Datei
mit `EXP_TEST_DB_FILE` und die ihres Clusters (eZDFS auf SQLite) mit `EXP_TEST_DFS_FILE`. Die Datei selbst braucht einen
Testnamen, ein Verzeichnis darüber zählt nicht, und Links wird zuerst gefolgt. Eine Datei ohne Testnamen bleibt
abgelehnt, auch wenn sie übergeben wird. Geben Sie ihr einen Namen ohne Endung (`exp_test`), dann laufen auch die Tests,
die in die Site schreiben:

```sh
EXP_TEST_DB_FILE=var/storage/sqlite3/exp_test php vendor/bin/phpunit --testsuite kernel-datatypes
```

Die Jobs auf GitHub haben keine installierte Site, dort werden diese Tests übersprungen. `.github/skipped-tests/` hält je
Job und Suite die bekannte Zahl übersprungener Tests mit den Gründen fest; ein Job schlägt fehl, wenn es mehr sind.
Erhöhen Sie eine Zahl nur, wenn die neuen Tests in diesem Job nicht laufen können, und nennen Sie den Grund.

Ein Test, der einen Prozess mit einer eigenen Liste von Variablen startet, gibt sie durch
`expTestChildEnvironment::with()`, das die des Testlaufs ergänzt (`expTestRunDatabaseChildTest` prüft es). Ein Prozess
ohne sie sieht aus wie die Site selbst und öffnet deren Datenbank. Auch ein Programm, das kein PHP ist (`mysql`,
`mongosh`), wird nicht geprüft.

Um nur die Tests der Dateien auszuführen, die eine Änderung berührt hat (statt der ganzen Suite), siehe
[nur die Tests einer Änderung ausführen](../../../funktionen/6.0/qualitaetspruefungen.md#nur-die-tests-einer-änderung-ausführen):
`tests/test-map.json` ordnet Quelldateien, Templates und Skripte den Tests zu, die sie abdecken.

Ein Test prüft jeden Standardwert, den eine aktualisierte Website behält, sodass eine spätere Änderung eine Funktion
nicht versehentlich einschalten kann: `tests/tests/kernel/classes/expShippedFeatureDefaultsTest.php` (L01, L02, L05,
L07, L08, L10, L13, L14, L18, L19, L22, L23, L27, L29, L30, L32, L33).

## Pro Funktion

Pfade sind relativ zu `tests/tests/`.

### Sicherheit und Sitzungen

| ID | Test | Was er prüft |
|---|---|---|
| L01 | `extension/ezjscore/ezjscServerRouterPolicyTest.php` | `ezjscnode` wird ohne *ezjscore / call* abgelehnt, wenn `RequirePolicy=enabled` gilt, mit der Richtlinie erlaubt, unverändert bei `disabled` oder ohne Einstellung; 403 nur, wenn jeder Aufruf aus diesem Grund abgelehnt wird |
| L02 | `kernel/classes/expPolicyOmitListTest.php`, `kernel/content/eZLoginTemplatesRegisterLinkTest.php` | `PolicyOmitListExclude[]` nimmt einen Eintrag heraus, nachdem jede Datei zusammengeführt ist; jedes Anmelde-Template fragt `can_open`, bevor es den Link zum Registrieren zeigt |
| L03 | `kernel/classes/eZUserLogoutTest.php` | nach dem Abmelden sind die Sitzung und ihre ID weg, über jeden Handler, und das Cookie ist mit demselben Pfad, derselben Domain, `Secure`, `HttpOnly`, `SameSite` abgelaufen; eine weiterlaufende Sitzung wird nicht zurückgeschrieben |
| L04 | `kernel/classes/expUserLoginIntegrityTest.php` | Duplikate gefunden (auch nach Groß- und Kleinschreibung), der Index abgelehnt, solange es Duplikate gibt, und danach hinzugefügt |
| L05 | `kernel/classes/expImageUploadValidatorTest.php`, `extension/ezjscore/ezjscServerFunctionsAjaxUploaderImageTest.php` | JPEG, PNG, GIF, WebP, AVIF akzeptiert; eine PHP-Datei namens `.jpg` abgelehnt; SVG abgelehnt, sofern nicht aufgeführt; der AJAX-Uploader lehnt ab, bevor er speichert |
| L06 | `kernel/classes/packages/eZStylePackageCreatorTest.php` | Vorschaubilder von Paketen und Bilder von Styles anhand ihres Inhalts geprüft |
| SameSite | `lib/ezsession/eZSessionSameSiteAliasTest.php` | `SameSite` gelesen, wenn `CookieSameSite` nicht gesetzt ist; `CookieSameSite` gewinnt |

### Diagnose und Protokollierung

| ID | Test | Was er prüft |
|---|---|---|
| L07 | `lib/ezutils/eZDebugDeprecatedTest.php` | eine Deprecation geht nach `deprecated.log`, wird gezählt, wird nicht im Speicher gehalten |
| L08 | `lib/ezfile/eZLogMaxSizeTest.php` | Rotation bei der INI-Größe; die Konstante und `setMaxLogSize()` gewinnen weiterhin |
| L09 | `lib/eztemplate/eZTemplateOperatorDefaultWarningTest.php` | die Warnung nennt Operator und Parameter, einmal |
| L10 | `kernel/common/eZTemplatesStatisticsReporterEditUrlTest.php` | der Bearbeitungslink folgt `UsedTemplateEditUrl`; leer ergibt den üblichen Link |
| L11 | `lib/ezdb/eZDBExceptionCodeTest.php` | `getCode()` ist die Fehlernummer des Treibers |
| L12 | `kernel/classes/eZContentCacheManagerThresholdWarningTest.php` | der Warnungstext mit Zahl der Knoten und Schwellenwert |

### Inhalte, Datentypen und die Administration

| ID | Test | Was er prüft |
|---|---|---|
| L13 | `kernel/content/eZAuditLocationTest.php` (live) | Hinzufügen und Entfernen von Orten und Ändern des Hauptorts schreiben jeweils ihr Ereignis mit den IDs von Objekt und Knoten |
| L14 | `kernel/content/eZContentFunctionCollectionSiteDataTest.php`, `kernel/classes/eZSiteDataCreateTest.php`, `kernel/classes/eZSiteDataCreateNewLiveTest.php` (live) | aufgeführte Namen lesbar, andere nicht; `create()` und `createNew()` |
| L15 | `kernel/content/eZAdminFullViewCopyButtonTest.php` | die Schaltfläche Kopieren zwischen Verschieben und Entfernen, nur mit Erstellrecht am Elternknoten aktiviert |
| L16 | `kernel/classes/datatypes/eZImageTypeAltTextTest.php`, `extension/ezjscore/ezjscServerFunctionsAjaxUploaderAltTextTest.php` | Pflicht-Alternativtext abgelehnt, wenn leer, akzeptiert, wenn angegeben; standardmäßig aus; das Feld des AJAX-Uploaders |
| L17 | `kernel/classes/datatypes/eZStringTypeTrimTest.php` | der gespeicherte Wert wird nur mit der Option getrimmt |
| L18 | `kernel/classes/eZNamePatternResolverClassTest.php`, `kernel/classes/eZNamePatternResolverLimitTest.php` | eine aufgeführte Klasse wird verwendet; eine nicht aufgeführte ignoriert und protokolliert; normale Muster und das Längenlimit unverändert |
| L19 | `kernel/content/eZContentFunctionCollectionClassFilterTypeTest.php` | leere Einstellung: die heutigen Ergebnisse; `include`: gefiltert |
| L20 | `kernel/content/eZEditLocationsVisibilityTest.php` | ein vorhandener Ort beginnt bei „Unverändert“ |
| L21 | `kernel/datatypes/eZSelectionMatrixViewTemplateTest.php` | kein überzähliges `<br />` |

### Rich-Text-Editor

| ID | Test | Was er prüft |
|---|---|---|
| L22 | `extension/ezoe/expOECustomTagListTest.php` | versteckte Tags werden nicht angeboten, aber weiterhin gerendert und bearbeitbar, wo sie existieren |
| L23 | `extension/ezoe/expOECustomTagAssetsTest.php` | das Stylesheet für den Editor und seine Dialoge, gültige Plugin-Skripte, die gestalteten Klassen, das Beispielbild im Dialog |
| L24 | — | ein JavaScript-Dialog, im Browser unter TinyMCE 3 und Tiptap geprüft |

### APIs und Einstellungen für Entwickler

| ID | Test | Was er prüft |
|---|---|---|
| L25 | `lib/ezutils/eZURIBuildTest.php` | relative und vollständige URLs, Siteaccess in den Modi URL und Host, dasselbe Ergebnis wie `ezurl` |
| L26 | `lib/ezutils/eZMailTransportSendTest.php` | der angegebene Transport wird nur für eine Nachricht verwendet |
| L27 | `kernel/common/eZTemplateRawURLEncodeOperatorTest.php` | `rawurlencode` / `rawurldecode` und ein nicht gesetzter Wert mit und ohne Kompilierung |
| L28 | `lib/ezutils/eZINIIncludeTest.php` | relatives Glob, Verschachtelung, Schleifen, eine fehlende Datei, ein Override, das einbindet, der INI-Cache, der die eingebundenen Dateien festhält und ihre Änderungen sieht |
| L29 | `kernel/error/ErrorHeaderListTest.php` | Header aus `HeaderList[]`, ungültige weggelassen, aus dem View-Cache erneut gesendet |
| L30 | `extension/ezjscore/ezjscServerFunctionsJsSearchSortByTest.php` | die Reihenfolge der Suche aus `SortBy[]` |
| L31 | `kernel/common/eZTemplateDesignResourceSetKeyValueTest.php` | `setKeyValue()` und der Schlüssel `layout` |

### URLs und Suche

| ID | Test | Was er prüft |
|---|---|---|
| L32 | `lib/ezutils/eZSysRequestURIDecodeOnceTest.php` | aus: die heutige Dekodierung; ein: `%2B` bleibt `+` |
| L33 | `lib/ezi18n/eZCharTransformTrailingCleanupTest.php` | aus: Aliase unverändert; ein: die Fälle von LoveStack |
| L34 | `kernel/search/eZSearchEngineIntegerClampTest.php` | Werte jenseits des Wertebereichs der Spalte werden ohne Fehler indiziert, pro Treiber |
| L35 | `kernel/datatypes/eZObjectRelationMetaDataTest.php` | Relationsfelder verknüpfter Objekte weggelassen, ein Zyklus von Relationen eingeschlossen |
| L36 | `kernel/classes/runnable/HideCronjobSearchIndexTest.php`, `kernel/classes/eZContentCacheEventSendersTest.php` | der Cronjob hide aktualisiert den Index; jeder Absender von `content/cache` übergibt Objekt-IDs |

### PHP-8-Prüfung, Migration und die eigenen Tests von LoveStack

- PHP-8-Prüfung: ein Regressionstest pro Stelle, aufgeführt in [php8-pruefung.md](php8-pruefung.md).
- Migration: `kernel/classes/expLoveStackCheckTest.php` und `kernel/classes/expLoveStackMigrateTest.php` auf
  Fixture-Datenbanken in der Form von LoveStack und von Exponential; `check` schreibt nichts, und `migrate` ändert nur
  seine zwei Zeilen und ist idempotent.
- Die eigenen Testfälle von LoveStack für Verhalten, das Exponential hat: [zuordnung-der-tests.md](zuordnung-der-tests.md).

Die URL-Optionen L32 und L33 wurden außerdem über die URL-Aliase einer ganzen Website mit ausgeschalteten und
eingeschalteten Optionen verglichen: Das Einschalten von L32 änderte keinen der Anfragepfade, und das Einschalten von
L33 änderte nur die IRI-Aliase, die ein doppeltes Anführungszeichen enthalten.

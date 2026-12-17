# Exponential Components unter PHP 8.6

Diese Seite erklärt, warum die Exponential Components (`se7enxweb/expcomponents-*`, die aus den Zeta Components
geforkten Bibliotheken des Kernels) unter PHP 8.6 laufen: was geprüft wurde, was geändert wurde, welche Änderungen von
PHP 8.6 für sie zählen und wo noch Probleme auftreten könnten. Die `README.md` jedes Pakets hat einen Abschnitt „PHP 8.6
compatibility“ mit den Einzelheiten für dieses Paket; diese Seite ist der Überblick. Was die Komponenten sind, beschreibt
[Exponential Components](expcomponents.md).

## Inhalt

1. [Kurz gesagt](#kurz-gesagt)
2. [Was geprüft wurde](#was-geprüft-wurde)
3. [Die Pakete](#die-pakete)
4. [Datenbanken, Dienste und Plattformen](#datenbanken-dienste-und-plattformen)
5. [Die Änderungen in PHP 8.5 und 8.6, die für diese Bibliotheken zählen](#die-änderungen-in-php-85-und-86-die-für-diese-bibliotheken-zählen)
6. [Wo noch Probleme auftreten könnten](#wo-noch-probleme-auftreten-könnten)
7. [Wie Sie ein Problem in Ihrer Installation finden](#wie-sie-ein-problem-in-ihrer-installation-finden)
8. [Wie Sie ein Problem melden](#wie-sie-ein-problem-melden)
9. [Verwandte Seiten](#verwandte-seiten)

## Kurz gesagt

| Frage | Antwort |
|---|---|
| Laufen die Komponenten unter PHP 8.6? | Ja. Die Testsuite jedes Pakets lief unter PHP 8.6, wobei Deprecations als Fehlschläge zählten, und jede Datei wurde mit dem ältesten vom Paket unterstützten PHP, mit 8.0 und mit 8.6 auf Syntax geprüft |
| Seit welchen Releases? | Die Releases, die unter [Die Pakete](#die-pakete) aufgeführt sind (2026-12-15) |
| Hat sich das älteste unterstützte PHP geändert? | Nein. Jede Korrektur läuft auf dem ältesten PHP, das jedes Paket vorher unterstützt hat |
| Läuft der Kernel mit ihnen unter PHP 8.6? | Ja. Exponential `main` wurde mit Composer unter PHP 8.6 mit den neuen Releases installiert; sein Autoloader, die Klassen der Komponenten und der Bootstrap des Kernels laden ohne Warnung und ohne Deprecation |
| Was muss eine Installation tun? | `composer update "se7enxweb/expcomponents-*"` ausführen; die Versionsbedingungen des Kernels akzeptieren die neuen Releases bereits |

## Was geprüft wurde

Für jedes der 21 Pakete:

- **Die Testsuite unter PHP 8.6**, mit `error_reporting=-1` und Deprecations, die zu Fehlschlägen werden, sodass eine
  Deprecation aus dem eigenen Code des Pakets den Lauf fehlschlagen lässt. Dieselbe Suite lief auch unter PHP 8.5, um
  eine Änderung von PHP 8.6 von einem Fehlschlag zu unterscheiden, den das Paket schon hatte.
- **Syntaxprüfung** (`php -l`) jeder Quell- und Testdatei mit dem ältesten PHP, das das Paket unterstützt, mit PHP 8.0
  und mit PHP 8.6, damit eine Korrektur keine Syntax verwenden kann, die ein älteres PHP ablehnt.
- **Statische Analyse**, wo das Repository sie einrichtet.
- **Continuous Integration:** PHP 8.6 wurde in jede Testmatrix aufgenommen, sodass jede spätere Änderung darauf getestet
  wird.
- **Composer:** Jedes Paket verlangt `"php": ">=7.1"` ohne obere Grenze, daher musste keine Versionsbedingung geändert
  werden.
- **Der Kernel:** Exponential `main` unter PHP 8.6 mit den neuen Releases installiert, dann eine Startprüfung, die den
  Autoloader, je eine Hauptklasse jeder Komponente, `eZINI`, `eZSys`, `eZTemplate` und `eZContentObject` lädt, eine Mail
  zusammensetzt und erzeugt und jede Warnung oder Deprecation als Fehlschlag wertet.

## Die Pakete

Jedes Paket wurde unter PHP 8.6 getestet und am 2026-12-15 veröffentlicht. „Tests unter 8.6“ zählt die Tests, die mit
Deprecations als Fehlschlägen liefen. Die zwölf Pakete, deren Releasenummer höher ist als das erste Release für PHP 8.6,
bekamen am selben Tag ein zweites Release für [Datenbanken, Dienste und Plattformen](#datenbanken-dienste-und-plattformen).

| Paket | Release | Tests unter 8.6 | Was sich für PHP 8.6 geändert hat |
|---|---|---|---|
| [expcomponents-base](https://github.com/se7enxweb/expcomponents-base) | 1.9.8 | 123, bestanden | Nichts musste geändert werden |
| [expcomponents-archive](https://github.com/se7enxweb/expcomponents-archive) | 1.5.6 | 366, bestanden | Nichts musste geändert werden |
| [expcomponents-authentication](https://github.com/se7enxweb/expcomponents-authentication) | 1.4.5 | 252, bestanden; die 31 LDAP-Tests laufen auch gegen OpenLDAP | Nichts musste geändert werden |
| [expcomponents-authentication-database-tiein](https://github.com/se7enxweb/expcomponents-authentication-database-tiein) | 1.2.3 | 35, bestanden mit SQLite, MySQL, MariaDB, PostgreSQL und Oracle | Optionale Objektparameter als nullable deklariert (implizit nullable ist seit 8.4 deprecated); Testeigenschaften deklariert |
| [expcomponents-cache](https://github.com/se7enxweb/expcomponents-cache) | 1.6.7 | 462, bestanden; die Memcache- und APCu-Tests laufen auch gegen memcached | Kein Array-Offset `null` für eine Cache-ID null; kein `unserialize()` einer leeren Metadatendatei; `setAccessible()` in Tests nur vor 8.1 |
| [expcomponents-configuration](https://github.com/se7enxweb/expcomponents-configuration) | 1.4.2 | 168, bestanden | Nullable Konstruktorparameter; `#[ReturnTypeWillChange]` an den Iterator-Methoden des INI-Parsers |
| [expcomponents-console-tools](https://github.com/se7enxweb/expcomponents-console-tools) | 1.7.7 | 789, bestanden | Nichts musste geändert werden |
| [expcomponents-database](https://github.com/se7enxweb/expcomponents-database) | 1.5.8 | 339, bestanden mit SQLite, MySQL, MariaDB, PostgreSQL und Oracle | Nichts musste geändert werden; `PDO::sqliteCreateFunction()` (deprecated in 8.5) wird bereits mit maskierten Deprecations aufgerufen |
| [expcomponents-debug](https://github.com/se7enxweb/expcomponents-debug) | 1.3.2 | 66, bestanden | Optionaler Parameter vor einem Pflichtparameter entfernt; `#[ReturnTypeWillChange]` am Stacktrace-Iterator |
| [expcomponents-event-log](https://github.com/se7enxweb/expcomponents-event-log) | 1.5.3 | 80, bestanden | `#[ReturnTypeWillChange]` an `getIterator()` des Writer-Stacks |
| [expcomponents-feed](https://github.com/se7enxweb/expcomponents-feed) | 1.4.9 | 848, bestanden | Nichts musste geändert werden |
| [expcomponents-graph](https://github.com/se7enxweb/expcomponents-graph) | 1.7.5 | 1239, bestanden | Konstruktor gibt keinen Wert mehr zurück (deprecated in 8.6); kein Array-Offset `null`; `imagedestroy()` nur vor 8.0; nullable Rotationsparameter |
| [expcomponents-image-analysis](https://github.com/se7enxweb/expcomponents-image-analysis) | 1.2.3 | 42, bestanden | Nichts musste geändert werden |
| [expcomponents-image-conversion](https://github.com/se7enxweb/expcomponents-image-conversion) | 1.5.3 | 252, bestanden (1 Test mit beschädigtem JPEG hängt von der ImageMagick-Version ab) | Nichts musste geändert werden; PHP 8.5 wurde in 1.5.2 behandelt |
| [expcomponents-mail](https://github.com/se7enxweb/expcomponents-mail) | 1.10.8 | 534, bestanden; die 351 Transporttests laufen auch gegen echte IMAP-, POP3- und SMTP-Server | Eine Testhilfe verwendete `__autoload()`; der Code der Komponente brauchte keine Änderung |
| [expcomponents-mvc-tools](https://github.com/se7enxweb/expcomponents-mvc-tools) | 1.2.6 | 186, bestanden | Nichts musste geändert werden |
| [expcomponents-persistent-object](https://github.com/se7enxweb/expcomponents-persistent-object) | 1.8.5 | 539, bestanden mit SQLite, MySQL, MariaDB und PostgreSQL | `SplObjectStorage::attach()` (deprecated in 8.5) in der Identity Map durch `offsetSet()` ersetzt |
| [expcomponents-signal-slot](https://github.com/se7enxweb/expcomponents-signal-slot) | 1.2.2 | 52, bestanden | Nichts musste geändert werden |
| [expcomponents-system-information](https://github.com/se7enxweb/expcomponents-system-information) | 1.1.5 | 23, bestanden auf x86- und ARM-Linux und auf macOS | Für PHP 8.6 musste nichts geändert werden |
| [expcomponents-webdav](https://github.com/se7enxweb/expcomponents-webdav) | 1.2.5 | 3318, bestanden | Kein `null` mehr an `strlen()` im Speicher-Backend und im Transport; Eigenschaft des Lock-Plugins deklariert; Tests aktualisiert |
| [expcomponents-workflow](https://github.com/se7enxweb/expcomponents-workflow) | 1.5.3 | 283, bestanden | `SplObjectStorage::contains()`/`attach()` (deprecated in 8.5) ersetzt; optionale Objektparameter als nullable deklariert; kein `null` mehr an `setAttribute()` |

Die Versionsbedingungen des Kernels (`~` und `^`) akzeptieren diese Releases bereits;
`composer update "se7enxweb/expcomponents-*"` installiert sie.

## Datenbanken, Dienste und Plattformen

Der GitHub-Actions-Workflow jedes Pakets behält seine Matrix von PHP 7.4 bis 8.6 und fügt nun Jobs unter PHP 8.0 und 8.6
für die Umgebungen hinzu, die die Matrix nicht erreicht:

| Paket | Zusätzliche Jobs | Einstellung, die ein lokaler Lauf verwendet |
|---|---|---|
| database, authentication-database-tiein | MySQL 8.4, MariaDB LTS, PostgreSQL 18, Oracle 23 Free | `ZETA_TESTSUITE_DSN` (Standard: SQLite im Speicher) |
| persistent-object | MySQL 8.4, MariaDB LTS, PostgreSQL 18 | `ZETA_TESTSUITE_DSN` |
| authentication | OpenLDAP mit dem Verzeichnis, das die LDAP-Tests erwarten | `AUTHENTICATION_LDAP_HOST`, `_PORT`, `_BASE` |
| mail | Dovecot (IMAP, POP3, SMTP-Submission, mit und ohne TLS) und Mailpit | `MAIL_TEST_HOST` und die Einstellungen `MAIL_TEST_*` in `tests/transports/server/README` |
| cache | memcached und APCu | `CACHE_TEST_MEMCACHE_HOST`, `CACHE_TEST_MEMCACHE_PORT`, `CACHE_TEST_REQUIRE_APCU` |
| system-information | ARM-Linux (`ubuntu-24.04-arm`) und macOS auf Apple Silicon | keine |

Ohne diese Einstellungen läuft jede Suite wie bisher und überspringt die Tests, die einen Server brauchen. Ist eine
Einstellung angegeben, lässt ein nicht erreichbarer Server den Lauf fehlschlagen, statt ihn zu überspringen.

Die Läufe gegen echte Server fanden Fehler, die die Läufe mit SQLite und die übersprungenen Läufe verborgen hatten,
behoben in diesen Releases:

- **Database 1.5.8:** `commit()` und `rollback()` werfen unter PHP 8 keine Ausnahme mehr, wenn MySQL oder MariaDB die
  Transaktion bei einer Schemaänderung schon beendet hat; PostgreSQL 10 und neuer wird an seiner vollen Version erkannt,
  daher braucht `md5()` kein pgcrypto mehr; `md5()` funktioniert unter Oracle 12c und neuer mit `STANDARD_HASH()`.
- **PersistentObject 1.8.5:** Ein fehlschlagender ID-Generator lässt keine Transaktion mehr offen; Relationstabellen
  werden gequotet, daher findet PostgreSQL sie.
- **Mail 1.10.8:** IMAP `fetchSizes()` nach UID liest die Antwort von Dovecot; SMTP DIGEST-MD5 sendet kein Realm, wenn
  der Server keins anbietet (RFC 2831), daher akzeptieren Dovecot und Cyrus die Anmeldung; mehrere seit PHP 8.1
  deprecated `null`-Argumente wurden aus IMAP- und SMTP-Pfaden entfernt.
- **SystemInformation 1.1.5:** Auf ARM-Linux werden Anzahl, Typ (zum Beispiel „ARM Neoverse-N2“) und Geschwindigkeit der
  CPU gelesen; unter macOS 11 und neuer funktioniert der Leser wieder (er las nur macOS 10) und benennt Chips von Apple
  Silicon. Der Test des CPU-Typs akzeptiert jeden Hersteller und prüft weiterhin, dass der Wert ein getrimmter, nicht
  leerer Name ist.
- **Graph 1.7.5:** Ohne die Erweiterung iconv wandelt der SVG-Treiber Text mit `mb_convert_encoding()` um, und ohne
  mbstring mit einer eigenen Umwandlung von UTF-8 nach ISO-8859-1; `utf8_decode()` wird nicht mehr verwendet. Der Aufruf
  von `create_function()` im Treiber, in PHP 8.0 entfernt, wurde eine Closure.

Tests, die Dateirechte ändern (base, authentication, cache, database, event-log, image-analysis, mail, webdav), werden
mit der Meldung „Running as root: file permissions are not enforced for root.“ übersprungen, wenn die Suite als root
läuft, weil root solche Dateien ohnehin lesen und schreiben kann. Sie laufen als gewöhnlicher Benutzer, wie in der CI.

Was diese Jobs nicht abdecken:

- PersistentObject unter Oracle: Der Schema-Writer von `zetacomponents/database-schema` (nicht geforkt) liest das
  Ergebnis einer Zählabfrage unter einem Schlüssel in Kleinbuchstaben, den Oracle in Großbuchstaben zurückgibt, daher
  lassen sich die Testtabellen nicht anlegen.
- Mail: Zwei Tests brauchen das Gmail-Konto des Upstream-Projekts, die Tests für SSLv2 und SSLv3 brauchen Protokolle, die
  ein aktuelles OpenSSL nicht mehr bietet, und die NTLM-Tests brauchen die Erweiterung `mcrypt` und einen Server, der
  NTLM anbietet.
- Authentication: Die Tests für OpenID und TypeKey brauchen Dienste im Internet.
- SystemInformation: die Leser für FreeBSD und Windows; die ARM- und macOS-Runner von GitHub melden keine
  CPU-Geschwindigkeit, daher wird der Geschwindigkeitstest dort übersprungen.

## Die Änderungen in PHP 8.5 und 8.6, die für diese Bibliotheken zählen

Die Komponenten stammen aus der Zeit von PHP 5. Die Änderungen in neueren PHP-Versionen, die Code dieses Alters
berühren, sind:

- **Nicht kanonische Casts** `(boolean)`, `(integer)`, `(double)` und `(binary)` sind seit PHP 8.5 deprecated; die
  kanonischen `(bool)`, `(int)`, `(float)` und `(string)` funktionieren in jeder PHP-Version.
- **Der Backtick-Operator** (Shell-Ausführung mit `` `...` ``) ist seit PHP 8.5 deprecated; `shell_exec()` tut dasselbe.
- **Funktionen, die zu No-ops wurden** und seit PHP 8.5 deprecated sind: `imagedestroy()`, `curl_close()`,
  `xml_parser_free()`, `finfo_close()`, `curl_share_close()`. Ihre Ressourcen sind seit PHP 8.0 Objekte, die automatisch
  freigegeben werden, daher wird der Aufruf unter PHP 8.0 und neuer übersprungen und für ältere Versionen beibehalten.
- **`__sleep()` und `__wakeup()`** sind zugunsten von `__serialize()` und `__unserialize()` weich deprecated.
- **`null` als Array-Offset** und **`case` gefolgt von einem Semikolon** sind seit PHP 8.5 deprecated.
- **Treiberspezifische PDO-Konstanten** an der Klasse `PDO` (zum Beispiel `PDO::MYSQL_ATTR_*`) sind zugunsten der
  Treiber-Unterklassen deprecated (`Pdo\Mysql::ATTR_*`, PHP 8.4 und neuer).
- **Einen Wert aus einem Konstruktor zurückzugeben** ist seit PHP 8.6 deprecated.
- **`SplObjectStorage::attach()`, `detach()` und `contains()`** sind seit PHP 8.5 deprecated; die `ArrayAccess`-Methoden
  `offsetSet()`, `offsetUnset()` und `offsetExists()` tun in jeder PHP-Version dasselbe.
- **Implizit nullable Parameter** (`Type $x = null` ohne `?`) sind seit PHP 8.4 deprecated.
- **`PDO::sqliteCreateFunction()`** ist seit PHP 8.5 zugunsten von `Pdo\Sqlite::createFunction()` deprecated.
- **Dynamische Eigenschaften** sind seit PHP 8.2 deprecated; die letzten Fälle, in Tests und im Lock-Plugin von WebDAV,
  wurden in diesen Releases behoben.

## Wo noch Probleme auftreten könnten

Die Prüfungen oben decken ab, was die Tests erreichen. Probleme könnten noch an diesen Stellen auftreten:

- **Codepfade ohne Tests.** Manche Klassen, Optionen und Fehlerzweige haben keinen Test. Eine Deprecation in einem
  solchen Pfad zeigt sich erst, wenn eine Installation ihn verwendet.
- **Kompatibilitätszweige.** Aufrufe, die in neuem PHP deprecated sind, werden für älteres PHP hinter einer
  Versionsprüfung (`PHP_VERSION_ID`) beibehalten. Eine falsche Prüfung würde sich als Deprecation in neuem PHP oder als
  fehlender Aufruf in altem PHP zeigen.
- **Erweiterungen und ihre Bibliotheken.** Das Verhalten hängt von PHP-Erweiterungen und den Systembibliotheken darunter
  ab: `iconv`, `mbstring` und `intl` (Zeichensatzumwandlung in Mail und Feed), `gd` und `imagick` oder das
  ImageMagick-Programm (ImageConversion, ImageAnalysis, Graph), `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite` und `oci8`
  (Database, PersistentObject), `memcache` und `apcu` (Cache), `zlib` und `bz2` (Archive), `openssl` (Mail über TLS).
  Die Tests laufen mit den Erweiterungen, die auf dem Testrechner vorhanden sind. Andere Datenbankversionen und andere
  Serversoftware als die unter [Datenbanken, Dienste und Plattformen](#datenbanken-dienste-und-plattformen) aufgeführten
  werden nicht getestet.
- **Plattformunterschiede.** Das Verhalten des Dateisystems (Rechte, Sperren, Groß- und Kleinschreibung) unterscheidet
  sich zwischen Linux, macOS und Windows; die meisten Suites laufen nur unter Linux. SystemInformation läuft auch auf
  ARM-Linux und macOS, nicht auf FreeBSD oder Windows.
- **Code von Dritten.** Erweiterungen und eigener Code, die die Komponenten aufrufen oder ihre Klassen erweitern, sind
  von den Tests der Pakete nicht abgedeckt.

## Wie Sie ein Problem in Ihrer Installation finden

1. Zeigen Sie auf einem Testsystem jede Deprecation an: `error_reporting = E_ALL` und `display_errors = On` (oder
   `log_errors = On` und das Protokoll beobachten), dann verwenden Sie die betreffende Funktion.
2. Lassen Sie die eigenen Tests eines Pakets mit Ihrem PHP laufen:

   ```bash
   git clone https://github.com/se7enxweb/expcomponents-<name>.git
   cd expcomponents-<name>
   composer install
   php -d error_reporting=-1 vendor/bin/phpunit
   ```

3. Prüfen Sie, welches Release installiert ist: `composer show "se7enxweb/expcomponents-*"`.

## Wie Sie ein Problem melden

Eröffnen Sie ein Issue im Repository des Pakets, `https://github.com/se7enxweb/expcomponents-<name>/issues`, mit dem
Paket und seiner Version, der PHP-Version, der Meldung mit ihrer Datei und Zeile und dem kleinsten Code, der es zeigt.
Wenn Sie nicht sicher sind, ob der Kernel oder eine Bibliothek schuld ist: Eröffnen Sie es bei
`se7enxweb/exponential`. Sicherheitsprobleme werden gemeldet, wie es die `SECURITY.md` des Kernels sagt, nie in einem
öffentlichen Issue. Mehr unter [Fehler melden und mitwirken](expcomponents.md#fehler-melden-und-mitwirken).

## Verwandte Seiten

- [Exponential Components](expcomponents.md)
- [Hinweise zum Upgrade: der Wechsel zu Exponential Components](../../bc/6.0/expcomponents.md)
- [Zu Exponential Components beitragen](../../anleitungen/zu-expcomponents-beitragen.md)

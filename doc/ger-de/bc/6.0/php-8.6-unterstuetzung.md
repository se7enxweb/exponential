# Unterstützung für PHP 8.6

PHP 8.6.0 wurde im November 2026 veröffentlicht. Exponential 6.0.15 unterstützt es ab Werk, standardmäßig, in jeder Installation. Exponential 6 ist so gebaut, dass es darauf mit demselben Code läuft, der unter PHP 7.4
bis 8.5 läuft: Es gibt keinen eigenen Zweig und kein eigenes Paket für PHP 8.6. Lesen Sie diese Seite, wenn Sie eine
Website auf PHP 8.6 umziehen, wenn Sie Code für den Kernel oder für Erweiterungen schreiben oder wenn Sie sich fragen,
warum ein Aufruf über `expPhpCompat` geht.

## Kurz gesagt

| | |
|---|---|
| Status | Unterstützt. Exponential 6.0.15 ist ab Werk mit PHP 8.6 kompatibel, in jeder Installation: Unterstützt: PHP 8.0 bis 8.6. Ohne Unterstützung nutzbar: PHP 7.4 (Exponential 6.0.15 und neuer). |
| Eine Codebasis | PHP 7.4 (ohne Unterstützung nutzbar) und 8.0 bis 8.6 (unterstützt) führen dieselben Dateien aus. Keine Syntax neuer als PHP 7.4 wird verwendet. |
| Verhalten unter 8.5 und älter | Unverändert. Jeder Ersatz liefert das Ergebnis, das der alte Aufruf lieferte. |
| Deprecations | Unter PHP 8.6 lässt eine Deprecation die Tests fehlschlagen (`error_reporting=E_ALL`, `--fail-on-deprecation`), daher wird eine Funktion, die PHP 8.6 als deprecated markiert, gefunden, bevor PHP 9 sie entfernt. |
| Composer | `composer.json` erlaubt `^8.6`, ebenso jedes verlangte Paket (`se7enxweb/tron` ab 0.0.0.19): Ein einfaches `composer install` funktioniert unter PHP 8.6. |
| Laufzeit | Getestet mit dem Build von PHP 8.6.0 von Plesk (`plesk-php86`, AlmaLinux 9 und 10). |

## Was PHP 8.6 ändert, das hier zählt

Die Liste wurde aus den `UPGRADING`-Hinweisen von PHP 8.6.0 erstellt (rückwärts inkompatible Änderungen, Deprecations,
geänderte Funktionen, INI-Änderungen) und auf drei Wegen gegen den Code geprüft: PHPCompatibility mit `testVersion`
7.4-8.6, ein Token-Scan jeder versionierten PHP-Datei nach jeder deprecated Funktion, Methode und jedem deprecated
Konstrukt, und die Testsuites unter PHP 8.6.0 mit jeder angezeigten Deprecation.

| Änderung in PHP 8.6 | Gefunden in | Korrektur |
|---|---|---|
| `strcoll()` deprecated | dem Template-Operator `strcoll`, der Sortierung des Länder-Datentyps | `expPhpCompat::strcoll()`: `strcoll()` vor 8.6; unter 8.6 `Collator` (intl) für dieselbe `LC_COLLATE`-Locale, `strcmp()` in der C-Locale |
| `metaphone()` deprecated, kein Ersatz in PHP | dem Template-Operator `metaphone` | `expPhpCompat::metaphone()`: `metaphone()` vor 8.6; unter 8.6 dieselbe Funktion mit unterdrückter Deprecation |
| `is_integer()`, `is_long()`, `is_double()`, `doubleval()` deprecated | dem Template-Operator `is_integer` (auf `is_integer()` abgebildet), der Informationssammlung, dem MySQLi-DFS-Backend | `is_int()` |
| `spl_object_hash()` deprecated | dem Migrationsstatus der API | `spl_object_id()` |
| Ein von `__construct()` zurückgegebener Wert deprecated | `ezpLanguageSwitcher` (`return $this`) | `return;` |
| Eine Klasse mit `SessionHandlerInterface` ohne `create_sid()` und `validateId()` erzeugt eine Warnung; `session_set_save_handler()` mit einem solchen Objekt deprecated | `ezpSessionHandlerAdapter` | beide Methoden hinzugefügt; siehe unten |
| `session.use_strict_mode`, `session.cookie_httponly` und `session.cookie_samesite` standardmäßig an | der Sitzung | nichts zu ändern: Der Kernel setzt die Cookie-Parameter selbst (`site.ini [Session] CookieHttponly`, `CookieSameSite`, standardmäßig Lax), und der Session-Handler akzeptiert die IDs, die er vorher akzeptierte |
| `trim()`, `ltrim()` und `rtrim()` entfernen standardmäßig auch einen Seitenvorschub (`\f`) | etwa 4 400 Aufrufen (PHPCompatibility meldet jeden einzeln) | keine: Ein Seitenvorschub am Rand eines Werts ist nie erwünscht; kein Test hängt davon ab, einen zu behalten |
| `fclose()`, `copy()` und `file_put_contents()` geben `false` zurück, wenn ein Flush oder Close fehlschlägt; der bz2-Wrapper von PHP 8.6.0 gibt für jeden `compress.bzip2://`-Stream, den er geschrieben hat, `false` zurück, obwohl die Datei vollständig ist | dem Audit-Archivierer (Format bzip2: jeder archivierte Tag wurde verworfen); dem Paketexport (`copy()` in eine `.tar.bz2`, Rückgabewert nicht verwendet, nicht betroffen) | ein als fehlgeschlagen gemeldetes Close zählt nur, wenn das Archiv beim Zurücklesen nicht die Größe seiner Quelle ergibt |
| `ReflectionProperty::setAccessible()` (deprecated seit 8.5, ohne Wirkung seit 8.1) | dem Befehl für das Velocity-Warm-up, dem Test-Toolkit, Tests | nur unter PHP älter als 8.1 aufgerufen, wie es der Kernel schon tat |

Nirgends im Kernel oder in den mitgelieferten Erweiterungen gefunden: `define()` mit einem dritten Argument, `is_a()` /
`is_subclass_of()` mit einem String und `$allow_string = false`, `return` in einem `finally`-Block, ein
Generator-Konstruktor, Funktionen oder Klassen namens `readonly`, `let` oder `is`, eine Klassenkonstante namens
`namespace`, die mbregex-Funktionen (`mb_ereg*()`, `mb_split()`), `mysqli::get_charset()`, `mysqli::stmt_init()`, die
CSV-Methoden von `SplFileObject`, die Sortiermethoden von `ArrayIterator`, `SORT_LOCALE_STRING`, Objekte, die an
`array_walk()`, `http_build_query()`, `mb_convert_variables()` oder die zlib- und bzip2-Stream-Filter übergeben werden.

PHPStan mit `phpVersion: 80600` (die Konfiguration des Kernels sonst unverändert) meldet nur ein Thema: 25
`unset()`-Aufrufe auf deklarierten Eigenschaften nicht finaler Klassen („might have hooks in a subclass“). Das ist zur
Laufzeit nur dann ein Fehler, wenn eine Unterklasse Property Hooks deklariert, was Code, der auf die Syntax von PHP 7.4
beschränkt ist, nicht kann; nichts zu ändern.

## Der Session-Handler

PHP 8.6 warnt, sobald die Klasse deklariert wird, dass einer Klasse, die `SessionHandlerInterface` implementiert,
`create_sid()` und `validateId()` fehlen (beide werden in PHP 9 Teil des Interfaces), und `session_set_save_handler()`
löst für ein solches Objekt eine Deprecation aus. `ezpSessionHandlerAdapter`, der jeden `ezpSessionHandler` an PHP
übergibt, hat jetzt beide.

PHP ruft die beiden Methoden in jeder Version auf, sobald ein Handler sie hat, nicht nur unter 8.6 (geprüft unter
PHP 7.4, 8.5 und 8.6), daher behalten sie das bisherige Verhalten bei:

- `validateId()` akzeptiert jede Session-ID, wie es PHP vorher für den Adapter tat, sofern der Handler kein eigenes
  `validateId()` hat. Das zählt unter PHP 8.6, wo `session.use_strict_mode` standardmäßig an ist: Ohne es würde der
  Adapter IDs ablehnen, die er unter 8.5 akzeptierte.
- `create_sid()` erzeugt eine ID so, wie es der eigene Generator von PHP tut (`session.sid_length` Zeichen zu
  `session.sid_bits_per_character` Bits; standardmäßig 32 hexadezimale Zeichen), sofern der Handler kein eigenes
  `create_sid()` hat.

Eine Erweiterung mit einer eigenen Klasse für `SessionHandlerInterface` braucht dieselben zwei Methoden.

## Wie der Ersatz funktioniert

`lib/phpcompat.php` definiert Funktionen, die einem *älteren* PHP fehlen, und wird nur dort gelesen. `expPhpCompat`
(`lib/ezutils/classes/expphpcompat.php`) ist die andere Hälfte: die Aufrufe des Kernels von Funktionen, die ein *neueres*
PHP als deprecated markiert, während der Kernel ihr Ergebnis noch braucht. Ihre Methoden laufen in jeder Version; jede
prüft `PHP_VERSION_ID` selbst, sodass keine Aufrufstelle es tut:

```php
// before 8.6: strcoll() itself; from 8.6: the same order without the deprecation
usort( $countries, function ( $a, $b ) { return expPhpCompat::strcoll( $a['Name'], $b['Name'] ); } );
```

Regeln für neuen Code:

- Rufen Sie keine Funktion auf, die PHP 8.6 als deprecated markiert. Wo ihr Ergebnis noch gebraucht wird (ein
  Template-Operator mit ihrem Namen), fügen Sie `expPhpCompat` eine Methode hinzu und rufen diese auf.
- Keine Syntax neuer als PHP 7.4 (die CI prüft jede Datei mit PHP 7.4 und 8.0).
- Eine Deprecation, die PHP 8.6 auslöst, lässt die Tests unter PHP 8.6 fehlschlagen, aus Ihrem eigenen Code ebenso wie
  aus den Tests.

Haben Sie kompilierte Templates aus der Zeit vor der Änderung, leeren Sie einmal den Template-Cache
(`php bin/php/ezcache.php --clear-id=template`), damit Templates, die `is_integer` verwenden, `is_int()` aufrufen.

## Wie es getestet wird

| Wo | Was |
|---|---|
| CI, `phpunit.yml` | die PHPUnit-Suites ohne Datenbank unter PHP 8.6 bei jedem Lauf (auch bei Pull Requests), mit `--display-deprecations --fail-on-deprecation` |
| CI, `quality.yml` (`php86`) | jede PHP-Datei mit PHP 8.6 auf Syntax geprüft, ein `composer install` für die Produktion, der Boot-Smoke-Test mit `error_reporting=E_ALL`; jede Deprecation oder Warnung lässt ihn fehlschlagen |
| CI, `quality.yml` (`php74`, `php80`) | unverändert: dieselben Dateien unter PHP 7.4 und 8.0 |
| CI, `phpunit.yml` (Datenbanktests) | MySQL und PostgreSQL 18 unter PHP 8.6 neben den Läufen unter PHP 8.3 |
| nas, nächtlich | jede Minor-Version von 7.4 bis 8.6 ohne Datenbank: PHPUnit unter 8.1 bis 8.6 (PHPUnit 10 und neuer brauchen 8.1), Syntax, Installation für die Produktion und Boot-Smoke-Test unter 7.4 und 8.0 |

PHPUnit selbst braucht PHP 8.1, daher wird der Code unter PHP 7.4 und 8.0 durch die Syntaxprüfung, die Installation für
die Produktion und den Boot-Smoke-Test geprüft (jede Klasse des Kernels und der Erweiterungen geladen, ein Template
gerendert), nicht durch die Suites.

## (Noch) nicht geändert

- `expPhpCompat::metaphone()` unterdrückt die Deprecation von PHP 8.6. Wenn PHP 9 `metaphone()` entfernt, gibt es einen
  leeren Schlüssel zurück, bis eine PHP-Portierung des Algorithmus es ersetzt.

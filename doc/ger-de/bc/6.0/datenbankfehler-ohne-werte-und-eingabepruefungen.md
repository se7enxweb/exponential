# Datenbankfehler ohne Werte, und Eingabeprüfungen

Lesen Sie diese Seite, wenn Sie `error.log` auswerten oder Datenbank-Exceptions abfangen: Ein fehlgeschlagenes
Statement wird jetzt mit der Form der Abfrage protokolliert, nicht mehr mit den Werten, die es trug, und die
Fehlermeldung der Datenbank erreicht `errorMessage()`, die Exception und die Logzeile des Exception-Handlers ohne die
Werte, die sie wiederholt. Bisher stand ein fehlgeschlagenes Statement (zum Beispiel ein doppelter Login) mit jeder
Zeichenkette und jeder Zahl im `error.log`, und unter dem Vorgabe-Reportmodus von PHP gelangte die Antwort des Servers
samt Wert über den Exception-Handler in die Logdatei.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | `eZDBInterface::failedQueryMessage()` maskiert das Statement (`statementWithoutValues()`) und den Grund (`reasonWithoutValues()`); MySQLi, PostgreSQL, SQLite3 und PDO setzen den maskierten Grund als `errorMessage()` und als Meldung der `eZDBException`. |
| Wer betroffen ist | Alle, die Zeilen fehlgeschlagener Abfragen im `error.log` nach Werten durchsuchen oder einen Datenbank-Fehlertext auf einen Wert prüfen. Der Abgleich auf Fehlernummer oder Schlüsselnamen funktioniert weiter. |
| Wie Sie es prüfen | `grep -n "reasonWithoutValues\|statementWithoutValues" lib/ezdb/classes/*.php` |
| Wie Sie es beheben | Lesen Sie die Werte aus der Anwendung, nicht aus dem Log. An Templates oder Einstellungen ist nichts zu ändern. |

## Datenbankfehler

### Was die Logzeile enthält

`eZDBInterface::statementWithoutValues( $sql, $backslashEscapes = true )` ersetzt Zeichenketten, Zahlen, Hex- und
Bitfolgen, mit Dollarzeichen begrenzte Zeichenketten und Kommentare durch `?`. Bezeichner in Backticks bleiben. Text,
der sich nicht zuverlässig maskieren lässt, wird gar nicht zurückgegeben (`[statement not logged]`).

`eZDBInterface::reasonWithoutValues( $reason )` ersetzt die Werte, die ein Server in seiner Meldung wiederholt: den
doppelten Eintrag, das beanstandete Literal, den Statement-Auszug hinter `near`, die fehlerhafte Zeile, Bytefolgen.
Namen von Schlüsseln, Spalten und Tabellen bleiben stehen, denn sie sind Schema, und die Administration braucht sie:

| Meldung des Servers | Protokolliert als |
|---|---|
| `Duplicate entry '<Wert>' for key 'login'` | `Duplicate entry ? for key 'login'` |
| `Incorrect integer value: '<Wert>' for column 'c' at row 1` | `Incorrect integer value: ? for column 'c' at row 1` |
| SQLite `near "<Token>": syntax error` | `near ?: syntax error` |
| PostgreSQL `invalid input syntax for type integer: "<Wert>"` | `invalid input syntax for type integer: ?` |

`eZDBInterface::readsBackslashEscapes()` sagt der Maskierung, ob die Verbindung einen Backslash in einer Zeichenkette
als Escape liest (MySQL-Vorgabe, PostgreSQL-Escape-Strings) oder wörtlich; eine Verbindung, die nicht antworten kann,
gilt als Ja.

### Was `errorMessage()` und die Exception enthalten

An jedem Fehlerpfad einer Abfrage, der `failedQueryMessage()` aufruft, setzt der Treiber zuerst seine `ErrorMessage` auf den
maskierten Grund; `errorMessage()` und die Meldung der `eZDBException` tragen ihn daher ebenfalls:

- `lib/ezdb/classes/ezmysqlidb.php`: auch im Standard-Reportmodus, in dem `mysqli_query()` selbst wirft. Die
  `mysqli_sql_exception` wird gefangen, ihre Meldung durch den maskierten Grund ersetzt und dasselbe Objekt erneut
  geworfen; Typ, Code und SQLSTATE bleiben, Aufrufer, die sie fangen, verhalten sich wie bisher.
- `lib/ezdb/classes/ezpostgresqldb.php`: der Standardmodus löst die PHP-Warnung, die die Servermeldung wiederholt,
  nicht mehr aus; der Fehler wird einmal protokolliert, maskiert.
- `lib/ezdb/classes/ezsqlite3db.php` und `lib/ezdb/classes/exppdodb.php`: an allen Fehlerpfaden maskiert, der Hinweis
  auf ein ausgelassenes Schreiben trägt das maskierte Statement.

Code, der auf die Fehlernummer (1062) oder die Wörter „Duplicate entry“ prüft, funktioniert weiter; beides bleibt im
maskierten Text.

### Was bleibt, wie es war

`reportQuery()` (Debugausgabe langsamer Abfragen und des SQL) ist unverändert: Wer sie einschaltet, will die Statements
lesen, und sie erreicht standardmäßig keine Logdatei. Die Busy-Meldung von SQLite enthält keine Werte und bleibt.

## Informationssammlung

`Collectinformation::collectorNode()` in `kernel/private/classes/views/content/collectinformation.php` bestimmt, mit
welchem Knoten die Sammelansicht arbeitet. Eine gepostete `ContentNodeID` gilt nur, wenn sie ein Standort des
gesammelten Objekts ist und der Besucher sie lesen darf. Sonst nimmt die Ansicht den Hauptknoten des Objekts, danach
seinen ersten lesbaren Standort; ein Objekt ohne lesbaren Standort antwortet „nicht verfügbar“. Bisher bestimmte jeder
gepostete Knoten die Template-Wahl, die Mailvariablen und die Weiterleitung, und ein Knoten, den es nicht gibt, beendete
die Anfrage mit einem Fatal Error.

Ein Formular, das einen Knoten postet, der kein lesbarer Standort seines Objekts ist, verhält sich jetzt, als hätte es
den eigenen Standort des Objekts gepostet. Die gesammelten Daten wurden schon immer für das Objekt gespeichert, nicht
für den Knoten; gespeicherte Daten ändern sich daher nicht.

## Cache der Paketdefinition

`eZPackage::fetchFromCache()` prüft eine zwischengespeicherte Paketdefinition mit derselben Prüfung wie die Paketdatei
(Version, Release und Typ). Ein Cache, der vor dieser Prüfung geschrieben wurde, konnte Markup in diesen Werten in die
Paketansichten tragen. `eZPackage::CACHE_CODE_DATE` ist angehoben, damit jeder Paket-Cache beim ersten Zugriff einmal
neu aufgebaut wird; von Hand ist nichts zu tun.

## Seite „Zugriff verweigert“

`checkAccess()` des Knotens liefert mit dem Listen-Schalter bei Verweigerung jetzt die Zugriffsliste, wie es
`eZContentObject::checkAccess()` tut; vorher kam `0` zurück, die Liste erreichte die Fehlerseite nie. Bei einer Richtlinie, die auf den
Besitzer beschränkt ist (`Owner` oder `ParentOwner`), trägt die Liste den Eintrag `Required`. `ShowAccessDeniedReason`
entscheidet wie bisher: der Grund jeder Richtlinie wird nur gezeigt, wenn der Wert `enabled` ist, und die Seite bricht
bei einer Owner-Richtlinie nicht mehr ab.

## Wo Sie nachsehen

| Aussage | Befehl |
|---|---|
| Hilfsmethoden | `grep -n "function statementWithoutValues\|function reasonWithoutValues\|function readsBackslashEscapes" lib/ezdb/classes/ezdbinterface.php` |
| Jeder Fehlerpfad maskiert | `grep -n "reasonWithoutValues" lib/ezdb/classes/*.php` |
| Paket-Cache | `grep -n "CACHE_CODE_DATE" kernel/classes/ezpackage.php` |
| Zugriffsliste | `grep -n "checkAccessWithoutMemberGuard" kernel/classes/ezcontentobjecttreenode.php; ls tests/tests/kernel/error/ErrorAccessDeniedReasonTest.php` |
| Tests | `vendor/bin/phpunit --no-coverage --filter 'eZDBInterfaceHelpersTest\|eZSQLite3FailedQueryLogTest\|expPDODBTest' --testsuite lib` |

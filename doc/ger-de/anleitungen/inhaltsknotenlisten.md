# Listen von Inhaltsknoten: die Abfrage, DISTINCT und `NodeListDistinct`

Diese Seite erklärt, wie Exponential eine Liste von Inhaltsknoten aus der Datenbank liest: die Abfrage hinter
`fetch( 'content', 'list' )`, `fetch( 'content', 'tree' )`, ihren `_count`-Fetches und den PHP-Methoden
`eZContentObjectTreeNode::subTreeByNodeID()`, `subTreeCountByNodeID()` und `subTreeMultiPaths()`. Sie sagt, wann
diese Abfrage die Datenbank um `SELECT DISTINCT` bittet, warum sie es nicht mehr immer tut, was das bringt und wie die
Einstellung `site.ini [ContentSettings] NodeListDistinct` die alte Abfrage zurückholt.

Sie richtet sich an Administratoren, Betreiber und Entwickler, die Slow-Query-Logs lesen. Jede Aussage unten wurde am
3. Dezember 2026 am Code dieses Repositorys geprüft; die Dateien sind unter [Quellen](#quellen) genannt.

[Anleitungen](README.md) · Siehe auch: [Betrieb einer Site](betrieb-einer-website.md) · [Benchmarks](benchmarking.md) ·
[Upgrade-Hinweise](../bc/6.0/knotenlisten-ohne-distinct.md) ·
[Englische Fassung](../../eng-us/guides/content-node-lists.md)

## Kurz gesagt

- Seit dem 3. Dezember 2026 (Linie 6.0.15) hat eine Knotenlisten-Abfrage `SELECT DISTINCT` nur dort, wo ein Join in
  ihr einem Knoten mehr als eine Zeile geben kann. Die einfache Liste, die fast jede Seite abfragt, hat es nicht mehr,
  und ihre Zählung verwendet `COUNT(*)` statt `COUNT(DISTINCT node_id)`.
- Die Listen sind dieselben: dieselben Knoten in derselben Reihenfolge mit denselben Zählungen. DISTINCT hat aus diesen
  Abfragen nichts entfernt; es hat MariaDB und MySQL nur gezwungen, jede passende Zeile in einer temporären Tabelle zu
  sammeln, bevor sie sortieren und das Limit anwenden konnten.
- Der Gewinn ist groß, wo eine Liste wenige Zeilen eines großen Teilbaums liest: die Suche nach dem vorigen
  und nächsten Thema eines Forums fiel von 1,85 s (Slow-Log, unter Last) oder 0,16 bis 0,34 s (eine Arbeitskopie) auf
  1 bis 2 ms; geblätterte Archivlisten, Sitemaps und die „Neueste“-Listen großer Sites sind 1,6- bis 2,5-mal schneller
  (siehe [Gemessen](#gemessen)).
- `NodeListDistinct=always` in `settings/override/site.ini.append.php` stellt die alten Abfragen sofort wieder her, für
  die ganze Site oder einen Siteaccess. Leeren Sie den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`) und laden
  Sie PHP-FPM neu oder starten Sie Velocity neu, wie bei jeder anderen Einstellung.

## 1. Die Abfrage

Eine Knotenliste verbindet immer vier Tabellen, was immer ihre Parameter sind:

| Tabelle | Verbunden über | Zeilen je Knoten |
|---|---|---|
| `ezcontentobject_tree` | die eigenen Zeilen der Liste, eine je Knoten | 1 |
| `ezcontentobject` | `id = ezcontentobject_tree.contentobject_id` (Primärschlüssel) | 1 |
| `ezcontentclass` | `id = ezcontentobject.contentclass_id AND version = 0` (Primärschlüssel `id, version`) | 1 |
| `ezcontentobject_name` | das Objekt und die Version des Knotens, mit der Sprachbedingung von `eZContentLanguage::sqlFilter()` | höchstens 1, siehe unten |

Die Parameter fügen dann Bedingungen zur `WHERE`-Klausel hinzu (Pfad, Tiefe, Klassenfilter, Sichtbarkeit, nur
Hauptknoten, Namensfilter, Attributfilter auf Knoten- und Objektspalten, die Leseberechtigung) und, bei manchen,
weitere Tabellen.

### Warum der Namens-Join eine Zeile gibt

`ezcontentobject_name` hat eine Zeile je Objekt, Version und Übersetzung. Die Sprachbedingung lässt je Version die
Zeile der am höchsten priorisierten Sprache durch, die das Objekt hat, oder die Zeile seiner immer verfügbaren Sprache,
wenn es keine der priorisierten hat:

- Jede priorisierte Sprache bekommt ein Gewicht, eine Zweierpotenz, die erste Sprache das höchste. Eine Namenszeile
  passt nur, wenn das Gewicht ihrer eigenen Sprache größer ist als die Gewichte der anderen priorisierten Sprachen des
  Objekts. Das Gewicht einer höheren Sprache ist größer als die Summe aller niedrigeren Gewichte und des Bits „immer
  verfügbar“ zusammen, also können die Zeilen zweier priorisierter Sprachen nie beide passen.
- Eine Zeile einer nicht priorisierten Sprache hat das Gewicht 0. Sie passt nur mit dem Bit „immer verfügbar“
  (`language_id & 1`) und nur, wenn das Objekt gar keine priorisierte Sprache hat. Dieses Bit steht auf einer
  Namenszeile je Version: der Zeile der Anfangssprache des Objekts.

Also gibt jede Version eine Namenszeile oder keine (ein Objekt ohne eine Sprache der Site, das die Liste wie bisher
weglässt). Am 3. Dezember 2026 wurden vier Produktionsdatenbanken auf die zwei Datenannahmen der Regel geprüft: keine
Version hatte zwei Namenszeilen mit dem Bit „immer verfügbar“, und keine Namenszeile trug zwei Sprachbits (257.299,
659.780, 72.747 und 16.329 Namenszeilen). Sollte eine Datenbank diese Regel je verletzen, hätte DISTINCT auch nicht
geholfen: die zusätzliche Zeile trägt einen anderen Namen und eine andere Übersetzung, und DISTINCT, das nur gleiche
Zeilen entfernt, hätte sie ebenfalls behalten.

### Was DISTINCT behält

`eZContentObjectTreeNode::nodeListNeedsDistinct()` behält `SELECT DISTINCT` (und `COUNT(DISTINCT node_id)`), wenn die
Abfrage eines davon hat, denn jedes verbindet eine weitere Tabelle, die einem Knoten mehr als eine Zeile geben kann:

| Parameter | Was er verbindet |
|---|---|
| `SortBy` `attribute` | `ezcontentobject_attribute` (und die eigene Tabelle des Datentyps bei eigener Sortierung) |
| `SortBy` `class_name` | `ezcontentclass_name` |
| `SortBy` `state` | `ezcobj_state`, `ezcobj_state_link` |
| `AttributeFilter` auf ein Attribut oder `class_name` | `ezcontentobject_attribute`, `ezcontentclass_name` |
| `ExtendedAttributeFilter` (jeder: seine Tabellen, Joins, Spalten oder sein GROUP BY) | was der Handler des Filters hinzufügt (eZ Tags, Relationen, Schlüsselwörter) |
| `GroupBy` | das GROUP BY der Liste |
| eine **Group**-Limitierung in den Leserichtlinien des Benutzers | eine temporäre Tabelle der Eigentümer in den Gruppen des Benutzers |
| eine **StateGroup**-Limitierung in den Leserichtlinien des Benutzers | `ezcobj_state_link`, `ezcobj_state_group`, `ezcobj_state` |

Ein Teil, der nicht das Array ist, das sein Builder liefert, behält DISTINCT ebenfalls: was nicht bekannt ist, ist
nicht bewiesen.

`subTreeMultiPaths()` behält DISTINCT, wenn einer seiner Pfade eines der obigen hat oder die Liste ein GROUP BY hat.

### Was es nicht behält

Diese fügen nur Bedingungen zur `WHERE`-Klausel hinzu, die eine Zeile weglassen, aber nie wiederholen können; die
Abfrage lässt DISTINCT mit ihnen weg:

- `Depth`, `DepthOperator`, `Limit`, `Offset`, `MainNodeOnly`, `IgnoreVisibility`, `ClassFilterType` und
  `ClassFilterArray`, `ObjectNameFilter`, `Language` und die Sprachliste der Site;
- `SortBy` auf `path`, `path_string`, `published`, `modified`, `modified_subnode`, `section`, `node_id`,
  `contentobject_id`, `depth`, `class_identifier`, `priority`, `visibility`, `name`;
- `AttributeFilter` auf Knoten- und Objektspalten: `modified_subnode`, `published`, `modified`, `section`, `depth`,
  `priority`, `owner`, `visibility`, `name`, `path`, `node_id`, `contentobject_id`, `class_identifier` und `state`
  (eine Unterabfrage in der `WHERE`-Klausel);
- die Limitierungen **Subtree**, **Node**, **Class**, **Section**, **Owner**, **User_Section**, **User_Subtree** der
  Leserichtlinien und die Bedingungen, die der Limitierungs-Handler einer Extension schreibt;
- mehrere Orte eines Objekts: sie sind mehrere Knoten mit eigener `node_id`, die DISTINCT nie zusammengelegt hat.

Die Zählung von `GroupByParent` (die Kinder jedes Knotens) gruppiert die Knoten nach ihrem Elternknoten; das gruppiert
Zeilen, es wiederholt keine, und die Zählung verwendet dort ebenfalls `COUNT(*)`.

## 2. Die Einstellung

```ini
[ContentSettings]
NodeListDistinct=auto
```

| Wert | Wirkung |
|---|---|
| `auto` (Standard; auch wenn die Einstellung fehlt) | DISTINCT und `COUNT(DISTINCT node_id)` nur für die unter [Was DISTINCT behält](#was-distinct-behält) genannten Abfrageformen |
| `always` | DISTINCT in jeder Knotenlisten-Abfrage und `COUNT(DISTINCT node_id)` in jeder Zählung, wie in jeder Version vor 6.0.15 |

Jeder andere Wert zählt als `always`.

### Zurück zu den alten Abfragen

Sollte eine Liste je abweichen oder eine Datenbank die neue Abfrage schlechter planen als die alte:

```bash
# settings/override/site.ini.append.php (oder site.ini.append.php eines Siteaccess für nur diesen)
#   [ContentSettings]
#   NodeListDistinct=always
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
systemctl reload <der PHP-FPM-Dienst der Site>                  # Apache mit PHP-FPM
./console exp:velocity restart                                   # Velocity
php bin/php/ezcache.php --clear-id=content --allow-root-user     # Seiten, die die Liste im Cache haben
```

`php bin/php/console exp:ini get site.ini/ContentSettings/NodeListDistinct siteaccess:<name>` zeigt, welchen Wert ein
Siteaccess liest.

### Gleichstand in der Sortierung

Eine Liste, die nach einem Schlüssel sortiert ist, den mehrere Knoten teilen (dasselbe `published`-Datum, dieselbe
`priority`), kommt in der Reihenfolge, in der die Datenbank diese Knoten findet, mit oder ohne DISTINCT; keine
Einstellung hat diese Reihenfolge je festgelegt. Ohne DISTINCT kann die Datenbank einen Index statt einer temporären
Tabelle durchlaufen, also können Knoten, die in jedem Sortierschlüssel gleich sind, in anderer Reihenfolge kommen als
vorher. Eine Liste, die durch solche Knoten blättert und eine feste Reihenfolge braucht, fügt einen letzten, eindeutigen
Sortierschlüssel hinzu: `array( array( 'published', false ), array( 'node_id', false ) )`.

## Gemessen

Die langsamsten Anweisungen des MariaDB-Slow-Logs vom 3. Dezember 2026 auf dem Datenbankserver der Sites, ausgeführt
auf nicht replizierten Arbeitskopien ihrer Inhaltstabellen (`ezcontentobject_tree`, `ezcontentobject`,
`ezcontentobject_name`, `ezcontentclass`), je drei Läufe, mit DISTINCT (vorher) und ohne (nachher). Jede davon ist die
einfache Form: vier Tabellen, die Berechtigungsbedingung in der `WHERE`-Klausel. Für jede hatte das volle Ergebnis
ohne `LIMIT` genauso viele Zeilen wie verschiedene Knoten; das Weglassen von DISTINCT hat also kein Ergebnis geändert.

| # | Site | Liste | Slow-Log: Aufrufe, Mittel | Vorher (DISTINCT) | Nachher | Gelesene Zeilen |
|---|---|---|---|---|---|---|
| 1 | share.exponential.earth | Forenthema, vorheriges: `modified_subnode < X`, `ORDER BY modified_subnode DESC, node_id`, `LIMIT 1` | 13.479 Aufrufe, 1,894 s | 0,163 s | 0,002 s | 1 von 1.649 |
| 2 | share.exponential.earth | Forenthema, nächstes: `modified_subnode > X`, aufsteigend, `LIMIT 1` | 9.491 Aufrufe, 1,841 s | 0,340 s | 0,001 s | 1 von 4.450 |
| 3 | Site B | Klasse 38 unter `/1/2/`, `ORDER BY published DESC LIMIT 46145, 300` | 2.764 Aufrufe, 2,132 s | 1,799 s | 1,087 s | 300 von 56.758 |
| 4 | Site C | `ORDER BY published DESC LIMIT 4038, 1` | 1.501 Aufrufe, 1,504 s | 0,099 s | 0,039 s | 1 von 4.338 |
| 5 | share.exponential.earth | ganzer Baum nach Pfad, `LIMIT 0, 49000` (Sitemap) | 626 Aufrufe, 2,988 s | 2,584 s | 1,053 s | 49.000 von 70.358 |
| 6 | share.exponential.earth | `subTreeMultiPaths()`, `ORDER BY published DESC LIMIT 30` | 460 Aufrufe, 3,874 s | 3,153 s | 1,566 s | 30 von 89.285 |
| 7 | Site D | `ORDER BY priority DESC LIMIT 17` | 692 Aufrufe, 2,173 s | 0,002 s | 0,002 s | 17 von 27 |
| 8 | share.exponential.earth | `ORDER BY modified DESC`, wenige Zeilen | 361 Aufrufe, 3,649 s | 2,559 s | 1,012 s | 7 von 89.484 |
| 9 | Site D | ohne Sortierung, `LIMIT 5018, 1` | 923 Aufrufe, 1,412 s | 0,105 s | 0,054 s | 1 von 5.574 |

Die Zeiten sind der Median von drei Läufen auf den Arbeitskopien, auf einem Server unter seiner normalen Last; die
Mittelwerte des Slow-Logs entstanden unter der Produktionslast des Tages, mit vielen gleichen Anweisungen zugleich,
daher sind sie höher. Zeile 7 war auf der Kopie schon schnell (ihre Slow-Log-Zeiten kamen vom Warten auf die anderen).
Die Zählungen derselben Listen (`COUNT(*)` statt `COUNT(DISTINCT node_id)`) fielen von 0,78 s auf 0,44 s für den
ganzen Baum von share.exponential.earth und von 0,62 s auf 0,55 s für die Liste der Zeile 3.

Was die Datenbank anders macht: mit DISTINCT zeigt `EXPLAIN` für diese Anweisungen `Using temporary`; MariaDB liest
jede passende Zeile, legt sie in eine temporäre Tabelle, um Duplikate zu entfernen, sortiert sie und wendet dann das
Limit an. Ohne DISTINCT kann sie die Zeilen in der Reihenfolge eines Index lesen und beim Limit aufhören.

## Tests

- `tests/tests/kernel/classes/eZContentObjectTreeNodeDistinctTest.php`: die Entscheidung für jeden Teil der Abfrage,
  ohne Datenbank.
- `tests/tests/kernel/classes/eZContentObjectTreeNodeDistinctEngineChecks.php`, ausgeführt von
  `eZContentObjectTreeNodeDistinctSqliteTest` (SQLite, im Prozess), `eZContentObjectTreeNodeDistinctDatabaseTest`
  (MySQL/MariaDB, PostgreSQL, Oracle) und `eZContentObjectTreeNodeDistinctMongoDBTest` (MongoDB): Objekte in einer,
  zwei und drei Sprachen, mit und ohne „immer verfügbar“, zwei Orte für einige, ein versteckter und ein unsichtbarer
  Knoten, zwei Eigentümer und Sektionen, ein Objekt, dessen aktuelle Version seine zweite ist; 27 Arten von Listen in
  sechs Spracheinstellungen, jede mit `auto` und mit `always` gelesen und gezählt. Beide müssen dieselben Knoten in
  derselben Reihenfolge mit denselben Zählungen liefern, keinen Knoten doppelt.

## Quellen

- `kernel/classes/ezcontentobjecttreenode.php`: `nodeListNeedsDistinct()`, `nodeListDistinctMode()`,
  `subTreeByNodeID()`, `subTreeCountByNodeID()`, `subTreeMultiPaths()`, `createSortingSQLStrings()`,
  `createAttributeFilterSQLStrings()`, `createPermissionCheckingSQL()`
- `kernel/classes/ezcontentlanguage.php`: `sqlFilter()`, `languagesSQLFilter()`
- `settings/site.ini`: `[ContentSettings] NodeListDistinct`
- MongoDB: `subTreeByNodeID()` und `subTreeCountByNodeID()` laufen dort als Aggregations-Pipelines und hatten nie
  DISTINCT; `subTreeMultiPaths()` geht über den SQL-Adapter, der die Abfrage mit und ohne DISTINCT liest.

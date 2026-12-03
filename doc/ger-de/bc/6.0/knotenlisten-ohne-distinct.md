# Knotenlisten lassen `SELECT DISTINCT` weg, wo kein Join einen Knoten wiederholen kann

Lesen Sie diese Seite, wenn Sie auf die Linie 6.0.15 aktualisieren und das Slow-Log Ihrer Datenbank lesen,
Abfragepläne vergleichen oder eigenen Code betreiben, der auf dem SQL von `eZContentObjectTreeNode` aufbaut. Seit dem
3. Dezember 2026 verlangen die Knotenlisten-Abfragen (`fetch( 'content', 'list' )`, `'tree'`, ihre Zählungen,
`subTreeByNodeID()`, `subTreeCountByNodeID()`, `subTreeMultiPaths()`) `SELECT DISTINCT` nur dort, wo ein Join in der
Abfrage einem Knoten mehr als eine Zeile geben kann. Die Anleitung
[Listen von Inhaltsknoten](../../anleitungen/inhaltsknotenlisten.md) enthält die vollständige Regel, den Beweis und
die Messungen; Englisch: [Content node lists](../../../eng-us/guides/content-node-lists.md).

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | Die einfache Knotenliste (die vier Tabellen `ezcontentobject_tree`, `ezcontentobject`, `ezcontentclass`, `ezcontentobject_name`, Bedingungen nur im `WHERE`) ist `SELECT ...` statt `SELECT DISTINCT ...`, und ihre Zählung ist `COUNT(*)` statt `COUNT(DISTINCT ezcontentobject_tree.node_id)`. Eine Sortierung nach einem Attribut, dem Klassennamen oder einem Zustand, ein Attributfilter auf ein Attribut oder den Klassennamen, jeder erweiterte Attributfilter, ein `GroupBy` und eine Group- oder StateGroup-Limitierung in den Leserichtlinien des Benutzers behalten DISTINCT. Neue Einstellung `site.ini [ContentSettings] NodeListDistinct=auto` (`always` stellt die alten Abfragen wieder her). |
| Warum | DISTINCT hat aus der einfachen Liste nichts entfernt (jeder Knoten trifft eine Objekt-, eine Klassen- und eine Namenszeile), aber MariaDB und MySQL gezwungen, jede passende Zeile vor Sortierung und Limit in einer temporären Tabelle zu sammeln. Die Suche nach dem vorigen und nächsten Thema eines Forums dauerte im Slow-Log im Mittel 1,85 s; ohne DISTINCT dauert sie 1 bis 2 ms. |
| Wer betroffen ist | Jede Site, ohne etwas zu tun: die Listen enthalten dieselben Knoten in derselben Reihenfolge mit denselben Zählungen. Nur Knoten, die in jedem Sortierschlüssel gleich sind, können in anderer Reihenfolge kommen (keine Einstellung hat diese Reihenfolge je festgelegt). Code, der das erzeugte SQL liest oder umschreibt und `SELECT DISTINCT` erwartet, muss `SELECT` annehmen. |
| Wie prüfen | Nichts zu prüfen. Im Slow-Log beginnen die Knotenlisten nicht mehr mit `SELECT DISTINCT`; `EXPLAIN` einer einfachen Liste zeigt kein `Using temporary` mehr für das Entfernen von Duplikaten. `php bin/php/console exp:ini get site.ini/ContentSettings/NodeListDistinct global` gibt `auto` aus. |
| Wie zurück | `php bin/php/console exp:ini set site.ini/ContentSettings/NodeListDistinct always global` (oder ein Siteaccess-Bereich), dann `php bin/php/ezcache.php --clear-tag=ini`, PHP-FPM neu laden oder `exp:velocity restart`, und `--clear-id=content`. Jeder andere Wert als `auto` zählt als `always`. |
| Upgrade-Schritt | Keiner. Die Einstellung kommt mit `settings/site.ini`; keine Datenbankänderung. |

## Listen, die durch Gleichstände blättern

Eine Liste, die nur nach einem Schlüssel sortiert ist, den viele Knoten teilen (`published` eines Imports,
`priority` 0), und Seite für Seite gelesen wird (`Offset`), konnte einen Knoten auf zwei Seiten oder auf keiner liefern,
früher wie heute, sobald die Datenbank einen anderen Plan wählte. Ohne DISTINCT kann sie einen anderen Plan wählen als
bisher. Geben Sie einer solchen Liste einen eindeutigen letzten Sortierschlüssel:

```
fetch( 'content', 'list', hash( 'parent_node_id', 2,
                                'sort_by', array( array( 'published', false() ), array( 'node_id', false() ) ),
                                'offset', $offset, 'limit', 20 ) )
```

## Datenbanken

MySQL/MariaDB, PostgreSQL, SQLite und Oracle führen dasselbe SQL aus; die Ergebnismengen beider Einstellungen wurden auf
MariaDB 11.4, PostgreSQL 17 und 18 und SQLite verglichen (und die Entscheidung ohne Datenbank). Auf MongoDB sind
`subTreeByNodeID()` und `subTreeCountByNodeID()` Aggregations-Pipelines, die nie DISTINCT hatten; `subTreeMultiPaths()`
geht über den SQL-Adapter, der die Abfrage mit und ohne DISTINCT liest; derselbe Vergleich lief auf MongoDB 7.

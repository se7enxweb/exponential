# Eingebaute Suche: die besten Treffer zuerst

Lesen Sie diese Seite, wenn Ihre Website die eingebaute Suchmaschine verwendet (`eZSearchEngine`, eine Website ohne
Solr). Ihre Ergebnisse beginnen jetzt mit den besten Treffern. Bisher kamen sie allein in der Reihenfolge eines Datums,
sodass eine Seite mit genau den gesuchten Wörtern hinter Hunderten anderer stehen konnte.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | Eine Suche, die keine Reihenfolge verlangt, liefert: 1. die Objekte mit allen Suchwörtern im Titel, 2. die mit dem Suchtext genau so, wie er eingegeben wurde, 3. den Rest. Innerhalb jeder Gruppe kommt die neueste Änderung zuerst. |
| Welche Suchen | Die Suchseite (`content/search`), `content/advancedsearch`, die Suchvorschläge, `fetch( 'content', 'search' )` ohne `sort_by`, `eZSearch::search()` ohne `SortArray` und die Suche der REST- und GraphQL-APIs (`sort` = `relevance`). |
| Wer betroffen ist | Websites, deren Templates oder Code mit der früheren Reihenfolge rechnen: auf der Suchseite die neueste Änderung zuerst, überall sonst die älteste Veröffentlichung zuerst. Welche Objekte gefunden werden und wie viele, ändert sich nicht. |
| Was bleibt | Eine Suche, die eine Reihenfolge nennt, bekommt diese. Websites mit `ezfind` behalten die Bewertung von Solr. Der Index ändert sich nicht; nichts muss neu indexiert werden. |
| Wie es wieder wie früher wird | `DefaultSortOrder=date` in `[SearchSettings]` der `site.ini` |

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SearchSettings]
DefaultSortOrder=date
*/ ?>
```

Besucher können auf der Suchseite unter **Sortieren nach** eine andere Reihenfolge wählen, auch **Relevanz** auf einer
Website mit `DefaultSortOrder=date`.

## Was der Titel ist

Der Titel ist das, woraus die Klasse den Objektnamen bildet. Mit dem Namensmuster `<short_title|title>` zählen die
Attribute `short_title` und `title`, gleich wie sie heißen. Sie müssen in der Klasse **Durchsuchbar** sein, sonst stehen
ihre Wörter nicht im Index.

Wörter, die für die Suche zu häufig sind (`StopWordThresholdValue`, `StopWordThresholdPercent`), müssen nicht im Titel
stehen. Beim genauen Wortlaut zählt ihr Platz.

## In Templates und im Code

Die Reihenfolge lässt sich beim Namen verlangen, `score` oder `relevance`:

```smarty
{def $found = fetch( 'content', 'search', hash( 'text', $words, 'sort_by', array( 'score', false() ), 'limit', 10 ) )}
```

```php
$found = eZSearch::search( 'content languages', array( 'SortArray' => array( 'score', false ), 'SearchLimit' => 10 ) );
```

Die besten Treffer kommen immer zuerst; die Richtung spielt keine Rolle. Soll in einer Liste die älteste
Veröffentlichung zuerst kommen, nennen Sie es: `array( 'published', true() )`.

## Datenbanken

Die Reihenfolge ist auf SQLite, MySQL und MariaDB, PostgreSQL, Oracle und MongoDB dieselbe. Auf MongoDB, das die Texte
selbst durchsucht, ist der Titel der Objektname.

Gemessen mit 50.000 Objekten, dauerte die Suche nach einem Wort in der Hälfte von ihnen auf MySQL 3,6 statt 2,6
Sekunden und auf PostgreSQL 2,1 statt 1,7 Sekunden, auf SQLite und MongoDB etwa so lange wie vorher; auf Ihrem Server
sind die Zeiten andere.

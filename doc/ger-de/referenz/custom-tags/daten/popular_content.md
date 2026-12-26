# Beliebte Inhalte (`popular_content`)

Listet die meistgesehenen Inhalte eines Bereichs der Website, nach dem Seitenaufrufzähler.

Braucht den Aufrufzähler (Zählung in `site.ini [SiteSettings]` und den Cronjob `updateviewcount`); ohne ihn bleibt die Liste leer.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `star` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=popular_content` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Ordner des Bereichs | Knoten | Pflicht |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `5`; 1–50 |
| `layout` | Darstellung | Auswahl | Vorgabe `list`; `list` (Liste), `compact` (Kompakte Liste), `cards` (Karten), `table` (Tabelle) |
| `show_date` | Datum zeigen | Ja/Nein | Vorgabe `true` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="popular_content" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/popular_content.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

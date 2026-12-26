# Routenkarte (`map_route`)

Eine Wegbeschreibung von einem Ort zu einem anderen auf Google Maps, erst nach Zustimmung geladen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `map_route` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `signpost-split` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `route` |
| Suchindex | `title`, `from`, `to` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `from` | Von | Text | ja |  | höchstens 250 Zeichen |
| `to` | Nach | Text | ja |  | höchstens 250 Zeichen |
| `mode` | Verkehrsmittel | Auswahl | nein | `driving` | `driving`, `walking`, `cycling`, `transit` |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="map_route" custom:from="Example" custom:to="Example" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von Google Maps geladen; der Rahmen lädt erst nach Zustimmung. Der Link funktioniert immer. Die Hosts des Dienstes müssen in `[CustomTagSettings] ConsentFrameHosts[]` stehen.

## Barrierefreiheit

Der Platzhalter nennt den Dienst im Text; die Ladeschaltfläche ist eine echte Schaltfläche und der Link funktioniert immer. Der geladene Rahmen erhält den Titel als zugänglichen Namen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/map_route.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/map_route.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

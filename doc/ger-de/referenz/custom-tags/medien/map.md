# Karte (`map`)

Ein Ort auf OpenStreetMap oder Google Maps, der erst nach Zustimmung lädt, mit einem Link, der immer funktioniert.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `map` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | ja |
| Symbol im Editor | `geo-alt` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `map` |
| schema.org | `Place` (JSON-LD) |
| Suchindex | `title`, `address` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `latitude` | Breitengrad | Zahl | ja | `0` | -90 - 90 |
| `longitude` | Längengrad | Zahl | ja | `0` | -180 - 180 |
| `address` | Adresse | Text | nein |  | höchstens 250 Zeichen |
| `zoom` | Zoomstufe | Zahl | nein | `14` | 1 - 19 |
| `provider` | Dienst | Auswahl | nein | `openstreetmap` | `openstreetmap`, `google_maps` |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="map" custom:latitude="0" custom:longitude="0" custom:provider="openstreetmap" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von OpenStreetMap geladen; der Rahmen lädt erst nach Zustimmung. Der Link funktioniert immer. Die Hosts des Dienstes müssen in `[CustomTagSettings] ConsentFrameHosts[]` stehen.

## Barrierefreiheit

Der Platzhalter nennt den Dienst im Text; die Ladeschaltfläche ist eine echte Schaltfläche und der Link funktioniert immer. Der geladene Rahmen erhält den Titel als zugänglichen Namen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/map.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/map.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

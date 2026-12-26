# Straßenansicht (`street_view`)

Eine Straßenansicht eines Ortes in Google Street View, erst nach Zustimmung geladen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `street_view` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `geo-alt` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `street_view` |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `latitude` | Breitengrad | Zahl | ja | `0` | -90 - 90 |
| `longitude` | Längengrad | Zahl | ja | `0` | -180 - 180 |
| `heading` | Blickrichtung (Grad) | Zahl | nein | `0` | 0 - 359 |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="street_view" custom:latitude="0" custom:longitude="0" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von Google Maps geladen; der Rahmen lädt erst nach Zustimmung. Der Link funktioniert immer. Die Hosts des Dienstes müssen in `[CustomTagSettings] ConsentFrameHosts[]` stehen.

## Barrierefreiheit

Der Platzhalter nennt den Dienst im Text; die Ladeschaltfläche ist eine echte Schaltfläche und der Link funktioniert immer. Der geladene Rahmen erhält den Titel als zugänglichen Namen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/street_view.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/street_view.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

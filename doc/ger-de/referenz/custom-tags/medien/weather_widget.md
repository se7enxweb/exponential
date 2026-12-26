# Wetterkarte (`weather_widget`)

Eine Live-Wetterkarte rund um einen Ort von Windy, erst nach Zustimmung geladen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `weather_widget` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `sun` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `weather` |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `latitude` | Breitengrad | Zahl | ja | `0` | -90 - 90 |
| `longitude` | Längengrad | Zahl | ja | `0` | -180 - 180 |
| `zoom` | Zoomstufe | Zahl | nein | `7` | 3 - 11 |
| `layer` | Ebene | Auswahl | nein | `wind` | `wind`, `rain`, `temp`, `clouds` |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="weather_widget" custom:latitude="0" custom:longitude="0" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von Windy geladen; der Rahmen lädt erst nach Zustimmung. Der Link funktioniert immer. Die Hosts des Dienstes müssen in `[CustomTagSettings] ConsentFrameHosts[]` stehen.

## Barrierefreiheit

Der Platzhalter nennt den Dienst im Text; die Ladeschaltfläche ist eine echte Schaltfläche und der Link funktioniert immer. Der geladene Rahmen erhält den Titel als zugänglichen Namen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/weather_widget.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/weather_widget.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

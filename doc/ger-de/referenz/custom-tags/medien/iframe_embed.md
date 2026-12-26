# Eingebettete Seite (`iframe_embed`)

Eine Seite einer vom Administrator erlaubten Site, in einem Rahmen, der erst nach Zustimmung lädt.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `iframe_embed` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `display` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `frame` |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Seitenadresse | Adresse (URL) | ja |  | nur https |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="iframe_embed" custom:url="https://www.example.org/" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von None geladen; der Rahmen lädt erst nach Zustimmung. Der Link funktioniert immer. Die Hosts des Dienstes müssen in `[CustomTagSettings] ConsentFrameHosts[]` stehen.

## Barrierefreiheit

Der Platzhalter nennt den Dienst im Text; die Ladeschaltfläche ist eine echte Schaltfläche und der Link funktioniert immer. Der geladene Rahmen erhält den Titel als zugänglichen Namen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/iframe_embed.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/iframe_embed.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

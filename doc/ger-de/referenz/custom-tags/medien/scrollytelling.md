# Scroll-Erzählung (`scrollytelling`)

Eine Geschichte, bei der ein Bild sichtbar bleibt und sich beim Scrollen durch die Textschritte ändert.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `scrollytelling` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `layout-sidebar-inset` |
| JavaScript | ja, `exp-media-scrolly.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail und Druck: statische Ersatzdarstellung |
| Erlaubte Kind-Tags | [`scrollytelling_step`](scrollytelling_step.md) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 200 Zeichen |
| `side` | Fixierte Seite | Auswahl | nein | `left` | `left`, `right` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="scrollytelling" custom:title="Example"><custom name="scrollytelling_step" custom:image="123"><paragraph>Text.</paragraph></custom></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/scrollytelling.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

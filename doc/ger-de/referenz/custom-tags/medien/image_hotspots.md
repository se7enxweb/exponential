# Bild mit Hotspots (`image_hotspots`)

Ein Bild mit nummerierten Punkten, die beim Auswählen eine kurze Notiz öffnen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `image_hotspots` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `geo-alt` |
| JavaScript | ja, `exp-image-hotspots.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Erlaubte Kind-Tags | [`image_hotspot`](image_hotspot.md) |
| Suchindex | `title`, `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Alternativtext | Text | nein |  | höchstens 250 Zeichen |
| `title` | Titel | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="image_hotspots" custom:image="123" custom:title="Example"><custom name="image_hotspot" custom:x="50" custom:y="50" custom:title="Example"><paragraph>Text.</paragraph></custom></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/image_hotspots.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/image_hotspots.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

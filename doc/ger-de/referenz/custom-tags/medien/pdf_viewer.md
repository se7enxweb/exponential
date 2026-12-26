# PDF-Viewer (`pdf_viewer`)

Eine PDF-Datei aus der Mediathek in der Seite angezeigt, mit Download-Link, der immer funktioniert.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `pdf_viewer` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | ja |
| Symbol im Editor | `file-earmark-pdf` |
| JavaScript | nein |
| Ausgaben | web, E-Mail (eigene Vorlage), Druck (eigene Vorlage) |
| schema.org | `DigitalDocument` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `file` | Datei | Knoten | ja |  |  |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `height` | Höhe | Auswahl | nein | `medium` | `small`, `medium`, `large` |
| `page` | Seite | Zahl | nein |  | 1 - 10000 |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="pdf_viewer" custom:file="123" custom:title="Example"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/pdf_viewer.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/pdf_viewer.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/print/pdf_viewer.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

# Bild mit sichtbarer Beschreibung (`alt_text_reveal`)

Ein Bild, dessen Textalternative alle Lesenden darunter öffnen und lesen können.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `alt_text_reveal` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `eye` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `alt` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | ja |  |  |
| `alt` | Bildbeschreibung | mehrzeiliger Text | ja |  | höchstens 2000 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="alt_text_reveal" custom:image="123" custom:alt="0:00 Intro"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/alt_text_reveal.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

# Aussprache (`pronunciation`)

Ein Wort mit Lautschrift und einer Aufnahme seiner Aussprache.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `pronunciation` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | im Text (inline) |
| Inhalt | nur Text |
| Im Standardsatz | nein |
| Symbol im Editor | `translate` |
| JavaScript | ja, `exp-media-audio.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail und Druck: statische Ersatzdarstellung |
| Suchindex | `ipa` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `ipa` | Lautschrift | Text | ja |  | höchstens 120 Zeichen |
| `file` | Audiodatei | Knoten | nein |  |  |
| `language` | Sprache | Text | nein |  | höchstens 35 Zeichen; Format geprüft |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph>A <custom name="pronunciation" custom:ipa="Example">Text</custom> inside a paragraph.</paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/pronunciation.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

# Fotonachweis (`photo_credit`)

Eine kurze Nachweiszeile für ein Foto oder anderes Medium, mit optionalem Link zur Urheberin oder zum Urheber.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `photo_credit` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | im Text (inline) |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `person-badge` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `name` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Fotograf | Text | ja |  | höchstens 120 Zeichen |
| `url` | Verweis | Adresse (URL) | nein |  |  |
| `source` | Quelladresse | Text | nein |  | höchstens 120 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph>A <custom name="photo_credit" custom:name="Example" custom:url="https://www.example.org/"></custom> inside a paragraph.</paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/photo_credit.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

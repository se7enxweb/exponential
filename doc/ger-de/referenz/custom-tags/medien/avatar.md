# Profilbild (`avatar`)

Ein rundes Porträt einer Person oder ein Platzhalter mit Initialen, im Text.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `avatar` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | im Text (inline) |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `person-circle` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `name` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `image` | Bild | Bild (Knoten) | nein |  |  |
| `name` | Bezeichnung | Text | ja |  | höchstens 120 Zeichen |
| `size` | Größe | Auswahl | nein | `medium` | `small`, `medium`, `large` |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph>A <custom name="avatar" custom:name="Example"></custom> inside a paragraph.</paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/avatar.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

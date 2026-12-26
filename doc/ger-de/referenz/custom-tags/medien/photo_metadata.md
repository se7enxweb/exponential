# Fotodetails (`photo_metadata`)

Kamera, Objektiv und Belichtungswerte eines Fotos, wie Fotografen sie angeben.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `photo_metadata` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | nichts (leer) |
| Im Standardsatz | nein |
| Symbol im Editor | `info-circle` |
| JavaScript | nein |
| Ausgaben | web |
| Suchindex | `camera`, `lens` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `camera` | Kamera | Text | nein |  | höchstens 80 Zeichen |
| `lens` | Objektiv | Text | nein |  | höchstens 80 Zeichen |
| `aperture` | Blende | Text | nein |  | höchstens 12 Zeichen |
| `exposure` | Belichtungszeit | Text | nein |  | höchstens 16 Zeichen |
| `iso` | ISO-Wert | Zahl | nein |  | 25 - 409600 |
| `focal` | Brennweite | Text | nein |  | höchstens 12 Zeichen |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="photo_metadata"></custom></paragraph>
```

## Barrierefreiheit

Native Elemente (figure, video, audio, details, Listen); Bilder haben eine Textalternative (die des Bildes, wenn das Tag keine angibt); per Skript ergänzte Schaltflächen haben Beschriftungen und sichtbaren Fokus; Bewegung endet bei prefers-reduced-motion. Farben kommen aus den Design-Tokens und behalten im hellen und dunklen Modus ihren Kontrast.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/photo_metadata.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

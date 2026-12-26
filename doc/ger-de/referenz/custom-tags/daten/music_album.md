# Musikalbum (`music_album`)

Ein Musikalbum mit Künstler, Label, Erscheinungsjahr, Titelzahl und Spielzeit, als schema.org-MusicAlbum ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `collection-play` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=music_album` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `music_track` |
| schema.org | `MusicAlbum` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `artist` | Künstler | Text | Pflicht; –200 |
| `label` | Label | Text | –100 |
| `year` | Jahr | Zahl | 1000–9999 |
| `tracks` | Titel | Zahl | 1– |
| `minutes` | Spielzeit | Zahl | 1– |
| `genre` | Genre | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="music_album" custom:title="Example" custom:artist="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/music_album.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

# Musiktitel (`music_track`)

Ein Titel eines Albums oder einer Playlist mit Nummer, Künstler und Länge.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `play-fill` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=music_track` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `number` | Nummer | Zahl | 1–999 |
| `title` | Titel | Text | Pflicht; –200 |
| `artist` | Künstler | Text | –200 |
| `length` | Länge | Text | –8 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="music_track" custom:title="Example" custom:length="3:45"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/music_track.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

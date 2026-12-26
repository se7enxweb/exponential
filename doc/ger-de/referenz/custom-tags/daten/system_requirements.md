# Systemanforderungen (`system_requirements`)

Die minimalen und empfohlenen Anforderungen einer Software: System, Prozessor, Arbeitsspeicher, Speicherplatz und mehr.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `cpu` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=system_requirements` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Anforderungen: minimal, empfohlen | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="system_requirements" custom:data="Operating system=Linux, Windows 11, macOS 14;Memory=4 GB, 8 GB;Disk=2 GB, 10 GB"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/system_requirements.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

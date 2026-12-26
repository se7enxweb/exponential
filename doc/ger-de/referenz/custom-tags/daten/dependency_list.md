# Abhängigkeiten (`dependency_list`)

Eine Tabelle der Pakete, von denen eine Software abhängt, mit Versionsbedingung, Lizenz und Zweck.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `box-seam` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=dependency_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Pakete: Version, Lizenz, Zweck | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="dependency_list" custom:data="php=^8.0, PHP-3.01, Runtime;ezcomponents=~2.0, BSD-3, Library"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dependency_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

# Dateibaum (`file_tree`)

Eine Verzeichnisstruktur als verschachtelte Liste, etwa der Aufbau einer Erweiterung oder eines Projekts, mit optionalen Kommentaren.

Einträge werden mit `;` getrennt; zwei Leerzeichen vor einem Eintrag je Ebene; Text nach `#` ist ein Kommentar.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `folder` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=file_tree` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `tree` | Baum | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="file_tree" custom:tree="extension/;  myext/;    settings/  # INI files;    design/"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/file_tree.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

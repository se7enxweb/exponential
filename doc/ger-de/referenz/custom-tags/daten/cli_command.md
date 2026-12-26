# Kommandozeilenbefehl (`cli_command`)

Dokumentiert einen Befehl eines Kommandozeilenwerkzeugs: was einzugeben ist, seine Optionen und was jede bewirkt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `terminal` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=cli_command` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `command` | Befehl | Text | Pflicht; –200 |
| `synopsis` | Aufruf | Text | –300 |
| `data` | Optionen: Option=Beschreibung | Mehrzeiliger Text | –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="cli_command" custom:command="exp:customtag:export" custom:synopsis="./console exp:customtag:export --labels" custom:data="--labels=Writes the labels of every language;--family=Writes the tags of one family only"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cli_command.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

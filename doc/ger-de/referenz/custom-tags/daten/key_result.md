# Schlüsselergebnis (`key_result`)

Ein messbares Schlüsselergebnis eines Ziels mit Anfangs-, Ist- und Zielwert und dem Fortschritt dazwischen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check2-square` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=key_result` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Schlüsselergebnis | Text | Pflicht; –200 |
| `start` | Anfang | Zahl | Vorgabe `0` |
| `current` | Aktuell | Zahl | Pflicht |
| `target` | Ziel | Zahl | Pflicht |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="key_result" custom:title="Example" custom:current="3" custom:target="3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/key_result.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

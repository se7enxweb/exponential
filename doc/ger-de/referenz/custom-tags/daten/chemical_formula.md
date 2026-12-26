# Chemische Formel (`chemical_formula`)

Eine chemische Formel im Text wie H2O oder CO2, Ziffern tiefgestellt und Ladungen hochgestellt.

Ziffern nach einem Buchstaben oder einer Klammer werden tiefgestellt; `^` leitet eine Ladung ein, etwa `SO4^2-`.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `asterisk` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=chemical_formula` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `formula` | Formel | Text | Pflicht; –60 |
| `name` | Name | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="chemical_formula" custom:formula="H2SO4" custom:name="sulfuric acid"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/chemical_formula.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

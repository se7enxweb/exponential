# Hochzählende Zahl (`count_up`)

Eine Zahl, die beim Sichtbarwerden von null hochzählt und dann als Endwert stehen bleibt.

Der Endwert steht in der Seite; das Skript animiert ihn nur, und gar nicht, wenn der Leser reduzierte Bewegung wünscht.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-up-circle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=count_up` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/count_up.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `value` | Endwert | Zahl | Pflicht |
| `label` | Beschriftung | Text | Pflicht; –200 |
| `prefix` | Präfix | Text | –10 |
| `suffix` | Suffix | Text | –10 |
| `duration` | Dauer in Sekunden | Zahl | Vorgabe `2`; 0–10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="count_up" custom:value="1250" custom:label="projects delivered" custom:suffix="+"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/count_up.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

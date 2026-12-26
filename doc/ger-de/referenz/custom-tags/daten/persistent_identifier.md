# Persistente Kennung (`persistent_identifier`)

Eine DOI-, ORCID-, ISBN-, ISSN-, ROR- oder Handle-Kennung im Text, mit ihrem Auflöser verlinkt, wo es einen gibt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `link-45deg` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=persistent_identifier` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `scheme` | Art | Auswahl | Pflicht; Vorgabe `doi`; `doi` (DOI), `orcid` (ORCID), `isbn` (ISBN), `issn` (ISSN), `ror` (ROR), `handle` (Handle) |
| `value` | Kennung | Text | Pflicht; –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="persistent_identifier" custom:scheme="doi" custom:value="10.1000/182"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/persistent_identifier.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

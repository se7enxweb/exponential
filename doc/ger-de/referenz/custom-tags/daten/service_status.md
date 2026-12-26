# Dienststatus (`service_status`)

Zeigt, ob Dienste in Betrieb, eingeschränkt, ausgefallen oder in Wartung sind, von Hand eingetragen oder aus einer externen Statusquelle gelesen.

Jede Zeile ist `dienst=status`, mit dem Status `operational`, `degraded`, `outage` oder `maintenance`.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=service_status` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Dienste mit Status | Mehrzeiliger Text | –8000 |
| `source` | Adresse der Quelle | Adresse (URL) | https |
| `path` | Pfad in der Quelle | Text | –200 |
| `name_field` | Spalte des Namens | Text | Vorgabe `name`; –100 |
| `status_field` | Spalte des Status | Text | Vorgabe `status`; –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="service_status" custom:data="Website=operational;Mail=degraded;API=maintenance"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/service_status.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

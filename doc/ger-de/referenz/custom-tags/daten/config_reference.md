# Konfigurationsreferenz (`config_reference`)

Eine Referenztabelle von Konfigurationseinstellungen mit Typ, Standardwert und Beschreibung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `gear` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=config_reference` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `file` | Datei | Text | –200 |
| `data` | Einstellungen: Typ, Standard, Beschreibung | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="config_reference" custom:file="site.ini [SiteSettings]" custom:data="SiteName=string, Exponential, The name of the site"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/config_reference.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

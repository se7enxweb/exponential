# Prüfsumme (`checksum`)

Die Prüfsumme eines Downloads, etwa SHA-256, vollständig gezeigt, mit einer Schaltfläche zum Kopieren.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `shield-lock` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=checksum` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/data_copy.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `algorithm` | Verfahren | Auswahl | Vorgabe `sha256`; `sha256` (SHA-256), `sha512` (SHA-512), `sha1` (SHA-1), `md5` (MD5) |
| `value` | Prüfsumme | Text | Pflicht; –128 |
| `file` | Datei | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="checksum" custom:value="9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/checksum.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

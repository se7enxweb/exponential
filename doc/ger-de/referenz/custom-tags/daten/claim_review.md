# Faktencheck (`claim_review`)

Prüft eine Behauptung und nennt ein Urteil wie wahr, irreführend oder falsch, als schema.org-ClaimReview ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `shield-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=claim_review` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `ClaimReview` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `claim` | Behauptung | Mehrzeiliger Text | Pflicht; –1000 |
| `claimant` | Aufgestellt von | Text | –200 |
| `verdict` | Bewertung | Auswahl | Pflicht; Vorgabe `unproven`; `true` (Wahr), `mostly_true` (Überwiegend wahr), `mixed` (Teils wahr), `misleading` (Irreführend), `false` (Falsch), `unproven` (Nicht belegt) |
| `date` | Geprüft am | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="claim_review" custom:claim="The bridge was built in 1890." custom:verdict="unproven"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/claim_review.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)

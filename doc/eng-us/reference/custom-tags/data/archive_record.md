# Archive record (`archive_record`)

An archival record with its reference code, dates, extent, creator and access conditions, after ISAD(G).

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `archive` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=archive_record` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `ArchiveComponent` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `reference` | Reference code | text | required; –100 |
| `dates` | Dates | text | –60 |
| `extent` | Extent | text | –100 |
| `creator` | Creator | text | –200 |
| `holder` | Held by | text | –200 |
| `access` | Access | select | default `open`; `open` (Open), `restricted` (Restricted), `closed` (Closed) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="archive_record" custom:title="Example" custom:reference="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/archive_record.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Product recall (`recall_notice`)

A product recall with the product, batch numbers, period sold, the hazard and what customers should do.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `exclamation-triangle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=recall_notice` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Product | text | required; –200 |
| `batches` | Batch numbers | text | –300 |
| `sold` | Sold between | text | –100 |
| `hazard` | Hazard | textarea | –1000 |
| `action` | What to do | textarea | –1000 |
| `date` | Recall date | date | required |
| `contact` | Hotline | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="recall_notice" custom:title="Example" custom:date="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recall_notice.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

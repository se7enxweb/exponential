# Timeline entry (`timeline_entry`)

One dated event of a timeline with a title; the date may be a year, a day or a span.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=timeline_entry` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `when` | When | text | required; –60 |
| `date` | Exact date | date |  |
| `title` | Title | text | required; –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="timeline_entry" custom:when="1999" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/timeline_entry.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

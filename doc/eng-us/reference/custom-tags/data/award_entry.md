# Award (`award_entry`)

One award with its year, category and the body that gave it.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `stars` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=award_entry` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `year` | Year | number | 1000–9999 |
| `title` | Award | text | required; –200 |
| `category` | Category | text | –200 |
| `by` | Awarded by | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="award_entry" custom:title="Example"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/award_entry.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

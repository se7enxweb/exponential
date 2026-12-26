# Content field (`content_field`)

Shows one field of another content object, such as the price of a product or the opening hours of an office, so it is kept in one place.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `input-cursor-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_field` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `node` | Content | node | required |
| `field` | Field identifier | text | required; –60 |
| `label` | Label | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_field" custom:node="2" custom:field="price"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_field.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

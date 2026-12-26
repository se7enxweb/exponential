# Linked from (`reverse_related`)

Lists the content that links to an object, such as every article that mentions a product page.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-repeat` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=reverse_related` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Content | node | required |
| `limit` | Number of items | number | default `5`; 1–50 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_date` | Show the date | boolean | default `true` |
| `show_intro` | Show the introduction | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="reverse_related" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/reverse_related.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

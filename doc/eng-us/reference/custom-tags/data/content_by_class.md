# Content of a class (`content_by_class`)

Lists every content object of one class anywhere below a node, such as all products or all locations, by name.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `collection` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=content_by_class` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Below | node | required |
| `classes` | Content class | text | required; –300 |
| `limit` | Number of items | number | default `20`; 1–200 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_intro` | Show the introduction | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="content_by_class" custom:node="2" custom:classes="product"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/content_by_class.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

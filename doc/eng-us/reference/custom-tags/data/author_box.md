# Author box (`author_box`)

Shows the author of a page with name, picture and short biography, from the user account, and links to their other articles.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-badge` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=author_box` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Person` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `node` | Author (user) | node | required |
| `role` | Role | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="author_box" custom:node="2" custom:role="Editor"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/author_box.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

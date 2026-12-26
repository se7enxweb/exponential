# Defined term (`defined_term`)

Marks the place in the text where a term is defined, optionally linked to its glossary page.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bookmark` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=defined_term` |
| Inline | yes |
| Contains | text only |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `node` | Glossary page | node |  |
| `term` | Term as listed | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="defined_term">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/defined_term.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

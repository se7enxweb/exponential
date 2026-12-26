# Compatibility matrix (`compatibility_matrix`)

Shows which versions or products work together, with supported, partly supported and not supported marks.

Each mark is `yes`, `partly` or `no`; anything else is shown as written.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check2-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=compatibility_matrix` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `series` | Columns | text | required; –400 |
| `data` | Rows with marks | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="compatibility_matrix" custom:series="PHP 8.1,PHP 8.3,PHP 8.5" custom:data="6.0.15=yes,yes,yes;6.0.14=yes,yes,partly;6.0.13=yes,partly,no"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/compatibility_matrix.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

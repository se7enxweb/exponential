# Emissions summary (`emissions_summary`)

The greenhouse gas emissions of an organization or product by scope, with the total and the year.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `cloud-arrow-down` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=emissions_summary` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `year` | Year | number | 1900–2200 |
| `scope1` | Scope 1 (direct) | number | 0– |
| `scope2` | Scope 2 (energy) | number | 0– |
| `scope3` | Scope 3 (value chain) | number | 0– |
| `target` | Target | text | –200 |
| `standard` | Standard | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="emissions_summary" custom:standard="GHG Protocol"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/emissions_summary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

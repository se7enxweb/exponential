# Bullet chart (`bullet_chart`)

Shows one measure against its target and against bands for poor, satisfactory and good.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=bullet_chart` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `value` | Value | number | required |
| `target` | Target | number |  |
| `poor` | Upper end of poor | number |  |
| `satisfactory` | Upper end of satisfactory | number |  |
| `max` | Maximum | number | default `100`; 0– |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="bullet_chart" custom:value="72" custom:target="80" custom:poor="50" custom:satisfactory="75"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bullet_chart.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

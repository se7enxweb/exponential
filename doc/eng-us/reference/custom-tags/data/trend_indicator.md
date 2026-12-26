# Trend indicator (`trend_indicator`)

An inline change in percent with an arrow that says whether a value went up or down.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-up-right` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=trend_indicator` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `change` | Change | number | required |
| `unit_kind` | Shown as | select | default `percent`; `percent` (Percent), `points` (Percentage points), `number` (Number) |
| `better` | Better is | select | default `higher`; `higher` (Higher), `lower` (Lower) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="trend_indicator" custom:change="4.2"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/trend_indicator.tpl` and `.../ezxmltags/email/trend_indicator.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

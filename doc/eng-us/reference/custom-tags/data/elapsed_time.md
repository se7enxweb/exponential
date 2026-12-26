# Elapsed time (`elapsed_time`)

Shows how long ago something began, in years or days, such as the age of a company or a record streak.

The figure is computed when the page is rendered, so a cached page shows it as of its last render; years change once a year.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clock-history` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=elapsed_time` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Since | date | required |
| `unit_kind` | Count in | select | default `years`; `years` (Years), `days` (Days) |
| `label` | Label | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="elapsed_time" custom:date="1999-04-01" custom:label="of open source"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/elapsed_time.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

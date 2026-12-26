# Standard (`standard_reference`)

An inline reference to a technical standard such as ISO 9001:2015 or EN 301 549, with its title and status.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bookmark` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=standard_reference` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `number` | Number | text | required; –60 |
| `title` | Title | text | –300 |
| `status` | Status | select | default `current`; `current` (Current), `draft` (Draft), `withdrawn` (Withdrawn) |
| `url` | Address | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="standard_reference" custom:number="ISO 9001:2015"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/standard_reference.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

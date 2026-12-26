# Configuration reference (`config_reference`)

A reference table of configuration settings with their type, default and description.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `gear` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=config_reference` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `file` | File | text | –200 |
| `data` | Settings: type, default, description | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="config_reference" custom:file="site.ini [SiteSettings]" custom:data="SiteName=string, Exponential, The name of the site"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/config_reference.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

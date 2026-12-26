# Keyboard shortcuts (`shortcut_list`)

A table of keyboard shortcuts with their keys and what they do, with separate keys for macOS if wanted.

Each row is `action=keys, macOS keys`; keys are separated by `+`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `terminal` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=shortcut_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Actions with keys | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="shortcut_list" custom:data="Save=Ctrl+S, Cmd+S;Find=Ctrl+F, Cmd+F"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/shortcut_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Key result (`key_result`)

One measurable key result of an objective with start, current and target value and the progress between them.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `check2-square` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=key_result` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Key result | text | required; –200 |
| `start` | Start | number | default `0` |
| `current` | Current | number | required |
| `target` | Target | number | required |
| `unit` | Unit | text | –20 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="key_result" custom:title="Example" custom:current="3" custom:target="3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/key_result.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

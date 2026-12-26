# Counting figure (`count_up`)

A figure that counts up from zero when it comes into view, then stays as the final value.

The final value is in the page; the script only animates it, and not at all when the reader prefers reduced motion.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-up-circle` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=count_up` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |
| Script | `customtags/count_up.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `value` | Final value | number | required |
| `label` | Label | text | required; –200 |
| `prefix` | Prefix | text | –10 |
| `suffix` | Suffix | text | –10 |
| `duration` | Duration in seconds | number | default `2`; 0–10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="count_up" custom:value="1250" custom:label="projects delivered" custom:suffix="+"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/count_up.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Roadmap item (`roadmap_item`)

One item of a roadmap with its status and target period.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `flag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=roadmap_item` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `status` | Status | select | default `planned`; `planned` (Planned), `in_progress` (In progress), `done` (Done), `cancelled` (Cancelled) |
| `target` | Target period | text | –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="roadmap_item" custom:title="Example" custom:target="Q2 2027"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/roadmap_item.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Accessibility facts (`accessibility_facts`)

States the accessibility features of a place or event, such as step-free access, accessible toilets, hearing loops and sign language.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=accessibility_facts` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `step_free` | Step-free access | boolean | default `false` |
| `toilet` | Accessible toilet | boolean | default `false` |
| `parking` | Accessible parking | boolean | default `false` |
| `hearing_loop` | Hearing loop | boolean | default `false` |
| `sign_language` | Sign language | boolean | default `false` |
| `assistance_dogs` | Assistance dogs welcome | boolean | default `false` |
| `contact` | Contact for questions | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="accessibility_facts"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/accessibility_facts.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

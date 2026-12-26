# Syllabus (`syllabus`)

The units of a course in order, each with its topics and the week or session it is taught in.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `list-task` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=syllabus` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `learning_objective`, `timeline_entry` |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `term` | Term | text | –60 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="syllabus"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/syllabus.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

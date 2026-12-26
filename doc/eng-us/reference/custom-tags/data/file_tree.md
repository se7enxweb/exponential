# File tree (`file_tree`)

A directory structure as a nested list, such as the layout of an extension or a project, with optional comments.

Entries are separated by `;`; two spaces before an entry per level of depth; text after `#` is a comment.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `folder` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=file_tree` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `tree` | Tree | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="file_tree" custom:tree="extension/;  myext/;    settings/  # INI files;    design/"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/file_tree.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Live blog (`live_blog`)

Running coverage of an event with timed updates, newest first, marked up as a schema.org LiveBlogPosting.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `megaphone` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=live_blog` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `live_blog_update` |
| schema.org | `LiveBlogPosting` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `start` | Coverage starts | date |  |
| `ended` | Coverage has ended | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="live_blog"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/live_blog.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

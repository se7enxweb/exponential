# Course (`course`)

A course with its provider, code, level, duration, language and price, marked up as a schema.org Course.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `easel` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=course` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Course` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `provider` | Provider | text | –200 |
| `code` | Course code | text | –40 |
| `level` | Level | select | default ``; `` (Any), `beginner` (Beginner), `intermediate` (Intermediate), `expert` (Expert) |
| `hours` | Hours of study | number | 0– |
| `language` | Language | text | –20 |
| `mode` | Mode | select | default `onsite`; `onsite` (On site), `online` (Online), `blended` (Blended) |
| `price` | Price | text | –40 |
| `url` | Registration | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="course" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/course.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

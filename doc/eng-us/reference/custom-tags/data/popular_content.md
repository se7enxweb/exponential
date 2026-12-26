# Popular content (`popular_content`)

Lists the most viewed content of a section of the site, from the view counter.

Needs the view counter (`site.ini [SiteSettings]` view counting and the `updateviewcount` cronjob); without it the list is empty.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `star` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=popular_content` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `node` | Section folder | node | required |
| `limit` | Number of items | number | default `5`; 1–50 |
| `layout` | Layout | select | default `list`; `list` (List), `compact` (Compact list), `cards` (Cards), `table` (Table) |
| `show_date` | Show the date | boolean | default `true` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="popular_content" custom:node="2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/popular_content.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

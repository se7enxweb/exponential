# Feed list (`feed_list`)

Lists the newest entries of an external RSS or Atom feed, read on the server from an allowed host and cached.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `rss` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=feed_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `source` | Source address | url | required; https |
| `limit` | Number of items | number | default `5`; 1–50 |
| `show_date` | Show the date | boolean | default `true` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="feed_list" custom:source="https://example.org/feed.xml"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/feed_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Citation suggestion (`cite_this`)

Gives readers a ready citation of the page in APA, MLA or Chicago style, with a button to copy it.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=cite_this` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |
| Script | `customtags/data_copy.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `author` | Author | text | –300 |
| `title` | Title | text | required; –200 |
| `publisher` | Publisher or site | text | –200 |
| `date` | Published | date |  |
| `url` | Address | url | required |
| `style` | Style | select | default `apa`; `apa` (APA), `mla` (MLA), `chicago` (Chicago) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="cite_this" custom:author="Example, A." custom:title="Example" custom:url="https://example.org/article"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cite_this.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Language facts (`language_info`)

The key facts of a language: family, speakers, script, where it is spoken and its ISO code, marked up as a schema.org Language.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `translate` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=language_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Language` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Language | text | required; –200 |
| `native` | Native name | text | –100 |
| `family` | Family | text | –100 |
| `speakers` | Speakers | number | 0– |
| `script` | Script | text | –100 |
| `spoken_in` | Spoken in | text | –300 |
| `iso` | ISO 639 code | text | –3 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="language_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/language_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

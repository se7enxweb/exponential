# Country facts (`country_facts`)

The key facts of a country: capital, population, area, languages, currency, calling code and time zone, marked up as a schema.org Country.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `globe` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=country_facts` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Country` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Country | text | required; –200 |
| `capital` | Capital | text | –100 |
| `population` | Population | number | 0– |
| `area` | Area | number | 0– |
| `languages` | Languages | text | –200 |
| `currency` | Currency | text | –60 |
| `calling_code` | Calling code | text | –8 |
| `timezone` | Time zone | text | –60 |
| `iso` | ISO code | text | –3 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="country_facts" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/country_facts.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

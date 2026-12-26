# Glossary entry (`glossary_entry`)

One term of a glossary with its definition, abbreviation and other names.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bookmark` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=glossary_entry` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `DefinedTerm` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `term` | Term | text | required; –200 |
| `abbreviation` | Abbreviation | text | –40 |
| `also` | Also called | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="glossary_entry" custom:term="Latency"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/glossary_entry.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

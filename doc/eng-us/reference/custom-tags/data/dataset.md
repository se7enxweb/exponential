# Dataset (`dataset`)

Describes a published dataset with its license, coverage, version and keywords, marked up as a schema.org Dataset.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `database` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=dataset` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `data_download`, `data_dictionary`, `data_source` |
| schema.org | `Dataset` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `publisher` | Publisher | text | –200 |
| `license` | License address | url |  |
| `temporal` | Time covered | text | –100 |
| `spatial` | Area covered | text | –200 |
| `version` | Version | text | –40 |
| `modified` | Last updated | date |  |
| `keywords` | Keywords | text | –300 |
| `url` | Landing page | url |  |
| `free` | Free to use | boolean | default `true` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="dataset" custom:title="Example" custom:temporal="2015/2025"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dataset.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

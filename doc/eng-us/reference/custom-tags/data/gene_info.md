# Gene (`gene_info`)

The key data of a gene: symbol, full name, organism, chromosome location and the protein it encodes, marked up as a schema.org Gene.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `diagram-2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=gene_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Gene` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `symbol` | Symbol | text | required; –20 |
| `title` | Full name | text | –200 |
| `organism` | Organism | text | –100 |
| `location` | Location | text | –40 |
| `protein` | Encodes | text | –200 |
| `identifier` | Database id | text | –40 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="gene_info" custom:symbol="BRCA1" custom:location="17q21.31"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/gene_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

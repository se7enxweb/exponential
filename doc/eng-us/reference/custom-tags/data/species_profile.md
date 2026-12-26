# Species profile (`species_profile`)

The profile of a species: scientific name, family, distribution, habitat, size and conservation status.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `globe2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=species_profile` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Taxon` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Common name | text | required; –200 |
| `scientific` | Scientific name | text | required; –200 |
| `family` | Family | text | –100 |
| `distribution` | Distribution | text | –300 |
| `habitat` | Habitat | text | –300 |
| `size` | Size | text | –60 |
| `status` | Conservation status | select | default `LC`; `LC` (Least concern), `NT` (Near threatened), `VU` (Vulnerable), `EN` (Endangered), `CR` (Critically endangered), `EW` (Extinct in the wild), `EX` (Extinct), `DD` (Data deficient) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="species_profile" custom:title="Example" custom:scientific="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/species_profile.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

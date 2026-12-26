# Medicine (`drug_info`)

The key facts of a medicine: active substance, form, strength, prescription status and manufacturer, marked up as a schema.org Drug.

The tag states facts; it is no substitute for advice from a professional.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `plus-lg` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=drug_info` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Drug` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `substance` | Active substance | text | required; –200 |
| `form` | Form | text | –60 |
| `strength` | Strength | text | –60 |
| `prescription` | Prescription | select | default `rx`; `otc` (Over the counter), `pharmacy` (Pharmacy only), `rx` (Prescription only) |
| `manufacturer` | Manufacturer | text | –200 |
| `atc` | ATC code | text | –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="drug_info" custom:title="Example" custom:substance="Example" custom:strength="400 mg"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/drug_info.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

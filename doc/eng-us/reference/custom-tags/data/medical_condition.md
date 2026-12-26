# Medical condition (`medical_condition`)

Describes a condition: other names, symptoms, causes, risk factors, diagnosis and treatment, marked up as a schema.org MedicalCondition.

The tag states facts; it is no substitute for advice from a professional.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clipboard-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=medical_condition` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `MedicalCondition` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `also` | Also called | text | –200 |
| `code` | ICD code | text | –20 |
| `symptoms` | Symptoms | textarea | –1000 |
| `causes` | Causes | textarea | –1000 |
| `risk` | Risk factors | textarea | –1000 |
| `treatment` | Treatment | textarea | –1000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="medical_condition" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/medical_condition.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

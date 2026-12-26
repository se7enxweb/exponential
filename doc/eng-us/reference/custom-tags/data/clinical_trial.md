# Clinical trial (`clinical_trial`)

A clinical trial with registry number, phase, condition, status, sponsor and enrollment, marked up as a schema.org MedicalTrial.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `clipboard-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=clinical_trial` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `MedicalTrial` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `registry` | Registry number | text | –40 |
| `phase` | Phase | select | default `2`; `1` (Phase 1), `2` (Phase 2), `3` (Phase 3), `4` (Phase 4) |
| `condition` | Condition | text | –200 |
| `status` | Status | select | default `recruiting`; `recruiting` (Recruiting), `active` (Active), `completed` (Completed), `terminated` (Terminated) |
| `sponsor` | Sponsor | text | –200 |
| `enrollment` | Participants | number | 0– |
| `url` | Registry entry | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="clinical_trial" custom:title="Example" custom:registry="NCT01234567"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/clinical_trial.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

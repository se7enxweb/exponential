# Job posting (`job_posting`)

A job offer with employer, place, type of employment, salary range and closing date, marked up as a schema.org JobPosting.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `briefcase` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=job_posting` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `JobPosting` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `employer` | Employer | text | required; –200 |
| `location` | Place | text | –200 |
| `remote` | Remote work | select | default `no`; `no` (On site), `hybrid` (Hybrid), `full` (Fully remote) |
| `employment` | Employment type | select | default `FULL_TIME`; `FULL_TIME` (Full time), `PART_TIME` (Part time), `CONTRACTOR` (Contract), `TEMPORARY` (Temporary), `INTERN` (Internship) |
| `salary_min` | Salary from | number | 0– |
| `salary_max` | Salary up to | number | 0– |
| `currency` | Currency | text | default `EUR`; –3 |
| `posted` | Posted on | date | required |
| `closes` | Apply by | date |  |
| `apply` | Application address | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="job_posting" custom:title="Example" custom:employer="Example" custom:posted="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/job_posting.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

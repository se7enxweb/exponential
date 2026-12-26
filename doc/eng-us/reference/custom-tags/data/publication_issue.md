# Publication issue (`publication_issue`)

One issue of a magazine or journal with volume, number, date and pages, marked up as a schema.org PublicationIssue.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=publication_issue` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `PublicationIssue` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `periodical` | Magazine or journal | text | required; –200 |
| `volume` | Volume | text | –20 |
| `issue` | Issue | text | –20 |
| `date` | Published | date |  |
| `pages` | Pages | number | 1– |
| `issn` | ISSN | text | –9 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="publication_issue" custom:title="Example" custom:periodical="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/publication_issue.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

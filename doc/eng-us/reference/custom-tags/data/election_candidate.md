# Candidate (`election_candidate`)

A candidate in an election with party, constituency, list position, profession and age.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=election_candidate` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Person` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Name | text | required; –200 |
| `party` | Party | text | –100 |
| `constituency` | Constituency | text | –100 |
| `list_position` | List position | number | 1– |
| `profession` | Profession | text | –100 |
| `born` | Year of birth | number | 1900–2100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="election_candidate" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/election_candidate.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

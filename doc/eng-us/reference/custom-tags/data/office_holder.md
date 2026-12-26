# Office holder (`office_holder`)

A person in public office with the office, the term, party and predecessor and successor.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-badge` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=office_holder` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Person` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Name | text | required; –200 |
| `office` | Office | text | required; –200 |
| `from_date` | In office since | date |  |
| `to_date` | In office until | date |  |
| `party` | Party | text | –100 |
| `predecessor` | Predecessor | text | –200 |
| `successor` | Successor | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="office_holder" custom:title="Example" custom:office="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/office_holder.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

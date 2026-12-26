# Conjugation table (`conjugation_table`)

The forms of a verb by person in one or more tenses, such as for a language course.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `translate` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=conjugation_table` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Persons with one form per tense | textarea | required; –8000 |
| `series` | Tenses | text | –400 |
| `lang` | Language | text | default `de`; –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="conjugation_table" custom:data="ich=bin, war;du=bist, warst;er/sie/es=ist, war" custom:series="Present, Past"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/conjugation_table.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

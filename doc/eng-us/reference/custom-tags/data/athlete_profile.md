# Athlete profile (`athlete_profile`)

The key facts of an athlete: sport, team, position, nationality, height and major achievements.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `person-badge` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=athlete_profile` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Person` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Name | text | required; –200 |
| `sport` | Sport | text | –60 |
| `team` | Team | text | –100 |
| `position` | Position | text | –60 |
| `nationality` | Nationality | text | –60 |
| `height` | Height | number | 50–260 |
| `achievements` | Achievements | text | –400 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="athlete_profile" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/athlete_profile.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Countdown (`countdown`)

Counts down the days, hours, minutes and seconds to a date and time, and says when it has passed.

Without the script the date and time are shown; the script adds the remaining time and updates it once a second, or once a minute when the reader prefers reduced motion.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `hourglass-split` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=countdown` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |
| Script | `customtags/countdown.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `date` | Date | date | required |
| `time` | Time | text | default `00:00`; –5 |
| `timezone` | UTC offset | text | default `+00:00`; –6 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="countdown" custom:date="2027-01-01" custom:timezone="+01:00"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/countdown.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

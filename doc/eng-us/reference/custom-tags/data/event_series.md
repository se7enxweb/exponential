# Event series (`event_series`)

A recurring series of events with its frequency, period and place; the single dates can be listed inside, marked up as a schema.org EventSeries.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `arrow-repeat` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=event_series` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Allowed child tags | `event`, `agenda_item` |
| schema.org | `EventSeries` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `frequency` | Frequency | select | default `monthly`; `weekly` (Weekly), `monthly` (Monthly), `yearly` (Yearly), `irregular` (Irregular) |
| `weekday` | Day | text | –60 |
| `start` | From | date |  |
| `end` | To | date |  |
| `location` | Place | text | –200 |
| `url` | Website | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="event_series" custom:title="Example" custom:weekday="First Friday"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event_series.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

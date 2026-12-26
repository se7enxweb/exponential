# Weather report (`weather_report`)

Current weather at a place: condition, temperature, wind, humidity and precipitation, as observed at a time.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `sun` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=weather_report` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Place | text | required; –200 |
| `condition` | Condition | select | default `sunny`; `sunny` (Sunny), `partly_cloudy` (Partly cloudy), `cloudy` (Cloudy), `rain` (Rain), `thunder` (Thunderstorm), `snow` (Snow), `fog` (Fog) |
| `temperature` | Temperature | number | -100–70 |
| `wind` | Wind speed | number | 0–500 |
| `humidity` | Humidity | number | 0–100 |
| `precipitation` | Precipitation | number | 0– |
| `observed` | Observed on | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="weather_report" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/weather_report.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Air quality (`air_quality`)

The air quality at a measuring station: the level in words, the index and the pollutant that sets it, with the time of the reading.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `speedometer2` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=air_quality` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `level` | Level | select | required; default `good`; `good` (Good), `fair` (Fair), `moderate` (Moderate), `poor` (Poor), `very_poor` (Very poor), `extremely_poor` (Extremely poor) |
| `index` | Index value | number | 0–1000 |
| `pollutant` | Main pollutant | select | default ``; `` (Not given), `pm25` (Fine particles (PM2.5)), `pm10` (Particles (PM10)), `o3` (Ozone), `no2` (Nitrogen dioxide), `so2` (Sulfur dioxide) |
| `station` | Station | text | –200 |
| `date` | Date | date |  |
| `time` | Time | text | –5 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="air_quality" custom:level="good"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/air_quality.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

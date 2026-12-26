# Weather forecast (`weather_forecast`)

A forecast for the coming days with condition, highest and lowest temperature and chance of rain, entered by hand or from a source.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `sun` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=weather_forecast` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Days: condition, high, low, chance of rain | textarea | required; –8000 |
| `place` | Place | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="weather_forecast" custom:data="Monday=Sunny, 18, 7, 10;Tuesday=Rain, 14, 9, 80"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/weather_forecast.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Coordinates (`geo_coordinates`)

An inline latitude and longitude written in degrees, minutes and seconds, linked to a map, marked up as schema.org coordinates.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `geo-alt` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=geo_coordinates` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| schema.org | `GeoCoordinates` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `latitude` | Latitude | number | required; -90–90 |
| `longitude` | Longitude | number | required; -180–180 |
| `map` | Map link | select | default `osm`; `osm` (OpenStreetMap), `none` (None) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="geo_coordinates" custom:latitude="52.5163" custom:longitude="13.3777"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/geo_coordinates.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

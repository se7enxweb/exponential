# Date (`formatted_date`)

An inline date written in the reader-facing format of the site language, machine readable for search engines.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `calendar3` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=formatted_date` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `date` | Date | date | required |
| `format` | Format | select | default `long`; `short` (Short), `long` (Long), `weekday` (With weekday), `year` (Year only), `month` (Month and year) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="formatted_date" custom:date="2026-12-26"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/formatted_date.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

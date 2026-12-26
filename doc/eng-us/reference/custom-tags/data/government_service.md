# Public service (`government_service`)

A public service with the office responsible, who may apply, fees, processing time and the documents needed, marked up as a schema.org GovernmentService.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `bank` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=government_service` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `GovernmentService` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `office` | Responsible office | text | –200 |
| `audience` | Who may apply | text | –200 |
| `fee` | Fee | text | –60 |
| `processing` | Processing time | text | –60 |
| `documents` | Documents needed | textarea | –1000 |
| `url` | Apply online | url |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="government_service" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/government_service.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

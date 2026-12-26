# API endpoint (`api_endpoint`)

Documents one endpoint of a web API: method, path, authentication, parameters and an example response.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `plug` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=api_endpoint` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `method` | Method | select | required; default `GET`; `GET` (GET), `POST` (POST), `PUT` (PUT), `PATCH` (PATCH), `DELETE` (DELETE) |
| `path` | Path | text | required; –300 |
| `auth` | Authentication | select | default `token`; `none` (None), `token` (Bearer token), `oauth` (OAuth 2), `basic` (Basic) |
| `data` | Parameters: type, required, description | textarea | –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="api_endpoint" custom:method="GET" custom:path="/api/v1/items/{id}" custom:data="id=integer, required, The id of the item"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/api_endpoint.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

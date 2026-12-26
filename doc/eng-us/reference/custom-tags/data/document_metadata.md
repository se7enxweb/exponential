# Document information (`document_metadata`)

The metadata of a document: identifier, version, status, language, author and dates.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `file-earmark` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=document_metadata` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `DigitalDocument` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `identifier` | Identifier | text | –100 |
| `version` | Version | text | –40 |
| `status` | Status | select | default `approved`; `draft` (Draft), `in_review` (In review), `approved` (Approved), `superseded` (Superseded), `withdrawn` (Withdrawn) |
| `language` | Language | text | –20 |
| `author` | Author | text | –200 |
| `created` | Created | date |  |
| `modified` | Last changed | date |  |
| `valid_until` | Valid until | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="document_metadata" custom:identifier="POL-2026-014" custom:language="en"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/document_metadata.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

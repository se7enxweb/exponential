# Persistent identifier (`persistent_identifier`)

An inline DOI, ORCID, ISBN, ISSN, ROR or Handle identifier, linked to its resolver where there is one.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `link-45deg` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=persistent_identifier` |
| Inline | yes |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `scheme` | Kind | select | required; default `doi`; `doi` (DOI), `orcid` (ORCID), `isbn` (ISBN), `issn` (ISSN), `ror` (ROR), `handle` (Handle) |
| `value` | Identifier | text | required; –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="persistent_identifier" custom:scheme="doi" custom:value="10.1000/182"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/persistent_identifier.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

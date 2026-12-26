# Changelog entry (`changelog_entry`)

One version in a changelog with its date and kind of change; the changes are listed inside.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `tag` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=changelog_entry` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `version` | Version | text | required; –40 |
| `date` | Release date | date |  |
| `kind` | Kind | select | default `release`; `release` (Release), `added` (Added), `changed` (Changed), `fixed` (Fixed), `removed` (Removed), `security` (Security) |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="changelog_entry" custom:version="6.0.15"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/changelog_entry.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

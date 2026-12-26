# Checksum (`checksum`)

The checksum of a download, such as SHA-256, shown in full with a button to copy it.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `shield-lock` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=checksum` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |
| Script | `customtags/data_copy.js` (enhances only; readable without it) |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `algorithm` | Algorithm | select | default `sha256`; `sha256` (SHA-256), `sha512` (SHA-512), `sha1` (SHA-1), `md5` (MD5) |
| `value` | Checksum | text | required; –128 |
| `file` | File | text | –200 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="checksum" custom:value="9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/checksum.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

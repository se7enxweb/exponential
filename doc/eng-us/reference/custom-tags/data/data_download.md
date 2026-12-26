# Data download (`data_download`)

A file of a dataset to download, with its format and size, marked up as a schema.org DataDownload.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `download` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=data_download` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| schema.org | `DataDownload` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Name | text | required; –200 |
| `url` | File address | url | required |
| `format` | Format | select | default `csv`; `csv` (CSV), `json` (JSON), `xlsx` (Excel), `xml` (XML), `parquet` (Parquet), `zip` (ZIP archive), `pdf` (PDF), `other` (Other) |
| `size` | Size | text | –30 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="data_download" custom:title="Example" custom:url="https://example.org/data/cities.csv" custom:size="2.4 MB"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_download.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

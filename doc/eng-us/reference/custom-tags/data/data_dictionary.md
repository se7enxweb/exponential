# Data dictionary (`data_dictionary`)

Describes the fields of a dataset or a form: name, type, whether it is required, and what it means.

Each row is `field=type,required,description`; required is `yes` or `no`.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `journal-text` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=data_dictionary` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Fields | textarea | required; –8000 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="data_dictionary" custom:data="id=integer,yes,Unique number of the record;name=text,yes,Name of the city;population=integer,no,Inhabitants on 31 December"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_dictionary.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

# Stock quote (`stock_quote`)

The price of a share or index at a time with its change, stated by hand from a source, such as in an investor news item.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `graph-up-arrow` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=stock_quote` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `symbol` | Symbol | text | required; –20 |
| `title` | Name | text | –200 |
| `exchange` | Exchange | text | –60 |
| `price` | Price | number | required |
| `currency` | Currency | text | default `EUR`; –3 |
| `change` | Change | number |  |
| `as_of` | As of | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="stock_quote" custom:symbol="EXP" custom:price="3"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/stock_quote.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

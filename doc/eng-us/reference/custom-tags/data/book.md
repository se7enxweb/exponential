# Book (`book`)

A book with author, publisher, year, ISBN, pages and edition, marked up as a schema.org Book.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `book` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=book` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Book` (JSON-LD) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | required; –200 |
| `author` | Author | text | required; –200 |
| `publisher` | Publisher | text | –200 |
| `year` | Year | number | 1000–9999 |
| `isbn` | ISBN | text | –17 |
| `pages` | Pages | number | 1– |
| `edition` | Edition | text | –60 |
| `language` | Language | text | –20 |
| `genre` | Genre | text | –100 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="book" custom:title="Example" custom:author="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/book.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

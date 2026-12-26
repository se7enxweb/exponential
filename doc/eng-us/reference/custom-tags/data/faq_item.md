# Question and answer (`faq_item`)

One question with its answer inside a list of frequently asked questions; the reader opens the answer.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `chat-square-text` |
| In the default set | yes |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `Question` (microdata) |
| Outputs | web, e-mail (own template), print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `question` | Question | text | required; –300 |
| `open` | Open at first | boolean | default `false` |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="faq_item" custom:question="How long does delivery take?"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/faq_item.tpl` and `.../ezxmltags/email/faq_item.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

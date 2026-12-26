# Vocabulary list (`vocabulary_list`)

Words in one language with their translation and an optional example, such as for a language lesson.

Each row is `word=translation`; a second value after a comma is an example sentence.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `translate` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=vocabulary_list` |
| Inline | no (block) |
| Contains | nothing (the tag is empty) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `title` | Title | text | –200 |
| `data` | Words with translations | textarea | required; –8000 |
| `from_lang` | Language of the words | text | default `de`; –10 |
| `to_lang` | Language of the translations | text | default `en`; –10 |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="vocabulary_list" custom:data="der Tisch=the table;die Stadt=the city"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vocabulary_list.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)

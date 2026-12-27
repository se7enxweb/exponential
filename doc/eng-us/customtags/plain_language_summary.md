# Plain language summary (`plain_language_summary`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A summary of the text in plain, easy words for readers who need it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[plain_language_summary]
Label=Plain language summary
Description=A summary of the text in plain, easy words for readers who need it.
Family=layout
Since=6.0.15
Icon=emoji-smile
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=lang
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="plain_language_summary" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="plain_language_summary" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="plain_language_summary" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'plain_language_summary' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Plain language summary**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |
| `lang` | text | text field (Language code, at most 35 characters) | no |

- `title`: Default: "In plain language".
- `lang`: Only when the summary is in another language than the page.

The dialog shows these fields in this order; its screenshot (`images/plain_language_summary-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-plain-language-summary" data-exp-tag="plain_language_summary" aria-labelledby="exp-tag-plain_language_summary-1"><p class="exp-tag-plain-language-summary__title" id="exp-tag-plain_language_summary-1">Title</p><div class="exp-tag-plain-language-summary__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "plain_language_summary",
    "tag": "plain_language_summary",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "lang",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

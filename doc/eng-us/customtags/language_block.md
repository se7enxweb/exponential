# Language passage (`language_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A passage in another language than the page, with its direction, so it is read out correctly. Meets WCAG 3.1.2 for whole passages.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[language_block]
Label=Language passage
Description=A passage in another language than the page, with its direction, so it is read out correctly.
Family=layout
Since=6.0.15
Icon=language-block
CustomAttributes[]
CustomAttributes[]=lang
CustomAttributes[]=dir
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=en
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
AttributeType[dir]=select
AttributeDefault[dir]=auto
AttributeOptions[dir]=auto;ltr;rtl
AttributeLabel[dir]=Text direction
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="language_block" custom:lang="en" custom:dir="auto"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="language_block" lang="en" dir="auto"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="language_block" dir="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'language_block' at /section/paragraph[1]/custom[1]: The attribute 'dir' must be one of: auto, ltr, rtl.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Language passage**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lang` | text | text field (Language code, at most 35 characters) | yes |
| `dir` | select | drop-down list: auto, ltr, rtl (default auto) | no |

The dialog shows these fields in this order; its screenshot (`images/language_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "language_block",
    "tag": "language_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "en"
      },
      {
        "name": "dir",
        "type": "select",
        "value": "auto"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

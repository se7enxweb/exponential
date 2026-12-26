# Read aloud (`read_aloud`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A button that reads a passage aloud with the speech synthesis of the browser. The module `customtags/read_aloud.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[read_aloud]
Label=Read aloud
Description=A button that reads a passage aloud with the speech synthesis of the browser.
Family=layout
Since=6.0.15
Icon=speaker-play
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
JavaScript[]
JavaScript[]=customtags/read_aloud.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="read_aloud"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="read_aloud"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="read_aloud" lang="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 45 characters -->
```

gives

> Custom tag 'read_aloud' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Read aloud**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lang` | text | text field (Language code, at most 35 characters) | no |

- `lang`: The language of the passage, when it differs from the page.

The dialog shows these fields in this order; its screenshot (`images/read_aloud-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-read-aloud" data-exp-tag="read_aloud" data-exp-play="Read aloud" data-exp-stop="Stop reading"><div class="exp-tag-read-aloud__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "read_aloud",
    "tag": "read_aloud",
    "library": true,
    "inline": false,
    "attributes": [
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

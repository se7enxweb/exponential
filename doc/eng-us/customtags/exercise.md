# Exercise (`exercise`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A task for the reader to practise what was explained.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[exercise]
Label=Exercise
Description=A task for the reader to practise what was explained.
Family=layout
Since=6.0.15
Icon=exercise
CustomAttributes[]
CustomAttributes[]=number
CustomAttributes[]=title
AttributeType[number]=text
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="exercise" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="exercise" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="exercise" number="xxxxxxxxxxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'exercise' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Exercise**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | text | text field (Number, at most 16 characters) | no |
| `title` | text | text field (Title, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/exercise-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "exercise",
    "tag": "exercise",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

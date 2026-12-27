# Flashcard (`flashcard`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A card with a question on the front and the answer on the back, for learning.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[flashcard]
Label=Flashcard
Description=A card with a question on the front and the answer on the back, for learning.
Family=layout
Since=6.0.15
Icon=card-heading
CustomAttributes[]
CustomAttributes[]=front
AttributeType[front]=text
AttributeRequired[front]=true
AttributeMax[front]=200
AttributeLabel[front]=Front side
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=front
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="flashcard" custom:front="Front side"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="flashcard" front="Front side"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="flashcard" front="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 characters -->
```

gives

> Custom tag 'flashcard' at /section/paragraph[1]/custom[1]: The attribute 'front' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Flashcard**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `front` | text | text field (Front side, at most 200 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/flashcard-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<details class="exp-tag exp-tag-flashcard" data-exp-tag="flashcard"><summary class="exp-tag-flashcard__front">Front side</summary><div class="exp-tag-flashcard__back"><p>Text</p></div></details>
```

**E-mail**

```html
<div><p><strong>Front side</strong></p><p>Text</p></div>
```

**Print and PDF**

```html
<details class="exp-tag exp-tag-flashcard" data-exp-tag="flashcard"><summary class="exp-tag-flashcard__front">Front side</summary><div class="exp-tag-flashcard__back"><p>Text</p></div></details>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "flashcard",
    "tag": "flashcard",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "front",
        "type": "text",
        "value": "Front side"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

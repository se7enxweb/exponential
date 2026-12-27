# Content origin notice (`content_origin_notice`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Discloses how the content was made, such as generated or assisted by artificial intelligence. Supports transparency duties such as Article 50 of the EU AI Act.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[content_origin_notice]
Label=Content origin notice
Description=Discloses how the content was made, such as generated or assisted by artificial intelligence.
Family=layout
Since=6.0.15
Icon=geo-alt
CustomAttributes[]
CustomAttributes[]=origin
AttributeType[origin]=select
AttributeDefault[origin]=ai_assisted
AttributeOptions[origin]=ai_generated;ai_assisted;human_reviewed
AttributeLabel[origin]=Origin
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="content_origin_notice" custom:origin="ai_assisted"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="content_origin_notice" origin="ai_assisted"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="content_origin_notice" origin="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'content_origin_notice' at /section/paragraph[1]/custom[1]: The attribute 'origin' must be one of: ai_generated, ai_assisted, human_reviewed.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Content origin notice**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `origin` | select | drop-down list: ai_generated, ai_assisted, human_reviewed (default ai_assisted) | no |

The dialog shows these fields in this order; its screenshot (`images/content_origin_notice-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "content_origin_notice",
    "tag": "content_origin_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "origin",
        "type": "select",
        "value": "ai_assisted"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

# Content warning (`content_warning`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Hides distressing content behind a warning that the reader opens deliberately. A `details` element: the warning is read first, the content only when opened.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[content_warning]
Label=Content warning
Description=Hides distressing content behind a warning that the reader opens deliberately.
Family=layout
Since=6.0.15
Icon=warning-eye
CustomAttributes[]
CustomAttributes[]=topic
AttributeType[topic]=text
AttributeRequired[topic]=true
AttributeMax[topic]=120
AttributeLabel[topic]=What the content shows
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=topic
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="content_warning" custom:topic="What the content shows"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="content_warning" topic="What the content shows"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="content_warning" topic="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'content_warning' at /section/paragraph[1]/custom[1]: The attribute 'topic' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Content warning**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `topic` | text | text field (What the content shows, at most 120 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/content_warning-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<details class="exp-tag exp-tag-content-warning" data-exp-tag="content_warning"><summary class="exp-tag-content-warning__summary">Content warning: What the content shows <span class="exp-tag-content-warning__hint">Show</span></summary><div class="exp-tag-content-warning__body"><p>Text</p></div></details>
```

**E-mail**

```html
<div><p><strong>Content warning: What the content shows</strong></p><p>Text</p></div>
```

**Print and PDF**

```html
<details class="exp-tag exp-tag-content-warning" data-exp-tag="content_warning"><summary class="exp-tag-content-warning__summary">Content warning: What the content shows <span class="exp-tag-content-warning__hint">Show</span></summary><div class="exp-tag-content-warning__body"><p>Text</p></div></details>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "content_warning",
    "tag": "content_warning",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "topic",
        "type": "text",
        "value": "What the content shows"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

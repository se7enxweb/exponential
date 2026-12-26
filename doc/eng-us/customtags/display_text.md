# Display text (`display_text`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short statement set in very large type, such as a key message.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[display_text]
Label=Display text
Description=A short statement set in very large type, such as a key message.
Family=layout
Since=6.0.15
Icon=display
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=large
AttributeOptions[size]=large;xlarge;huge
AttributeLabel[size]=Size
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="display_text" custom:size="large">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="display_text" size="large">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="display_text" size="purple">x</custom>
```

gives

> Custom tag 'display_text' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: large, xlarge, huge.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Display text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `size` | select | drop-down list: large, xlarge, huge (default large) | no |

The dialog shows these fields in this order; its screenshot (`images/display_text-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "display_text",
    "tag": "display_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "size",
        "type": "select",
        "value": "large"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

# Change bar (`change_bar`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A bar in the margin that marks a passage changed since the last version of a document.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[change_bar]
Label=Change bar
Description=A bar in the margin that marks a passage changed since the last version of a document.
Family=layout
Since=6.0.15
Icon=border-left
CustomAttributes[]
CustomAttributes[]=version
AttributeType[version]=text
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="change_bar"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="change_bar"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="change_bar" version="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 42 characters -->
```

gives

> Custom tag 'change_bar' at /section/paragraph[1]/custom[1]: The attribute 'version' must be at most 32 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Change bar**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `version` | text | text field (Version, at most 32 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/change_bar-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-change-bar" data-exp-tag="change_bar"><span class="exp-tag-sr">Changed</span><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-change-bar" data-exp-tag="change_bar"><span class="exp-tag-sr">Changed</span><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-change-bar" data-exp-tag="change_bar"><span class="exp-tag-sr">Changed</span><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "change_bar",
    "tag": "change_bar",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "version",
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

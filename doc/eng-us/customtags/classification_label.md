# Classification label (`classification_label`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The information security class of a document, such as public, internal or confidential.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[classification_label]
Label=Classification label
Description=The information security class of a document, such as public, internal or confidential.
Family=layout
Since=6.0.15
Icon=lock
CustomAttributes[]
CustomAttributes[]=level
AttributeType[level]=select
AttributeDefault[level]=internal
AttributeOptions[level]=public;internal;confidential;strictly_confidential
AttributeLabel[level]=Level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="classification_label" custom:level="internal"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="classification_label" level="internal"></custom>
```

An invalid value is refused; for example

```xml
<custom name="classification_label" level="purple"></custom>
```

gives

> Custom tag 'classification_label' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: public, internal, confidential, strictly_confidential.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Classification label**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `level` | select | drop-down list: public, internal, confidential, strictly_confidential (default internal) | no |

The dialog shows these fields in this order; its screenshot (`images/classification_label-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-classification-label exp-tag-classification-label--level-internal" data-exp-tag="classification_label">Internal</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "classification_label",
    "tag": "classification_label",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "level",
        "type": "select",
        "value": "internal"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```

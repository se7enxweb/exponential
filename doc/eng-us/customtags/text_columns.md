# Text columns (`text_columns`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Flows a long passage over several newspaper-style columns.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_columns]
Label=Text columns
Description=Flows a long passage over several newspaper-style columns.
Family=layout
Since=6.0.15
Icon=text-columns
CustomAttributes[]
CustomAttributes[]=count
CustomAttributes[]=rule
AttributeType[count]=select
AttributeDefault[count]=two
AttributeOptions[count]=two;three;four
AttributeLabel[count]=Number of columns
AttributeType[rule]=boolean
AttributeDefault[rule]=false
AttributeLabel[rule]=Line between columns
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="text_columns" custom:count="two" custom:rule="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="text_columns" count="two" rule="false"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="text_columns" count="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'text_columns' at /section/paragraph[1]/custom[1]: The attribute 'count' must be one of: two, three, four.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Text columns**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `count` | select | drop-down list: two, three, four (default two) | no |
| `rule` | boolean | checkbox (Line between columns) | no |

The dialog shows these fields in this order; its screenshot (`images/text_columns-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_columns",
    "tag": "text_columns",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "count",
        "type": "select",
        "value": "two"
      },
      {
        "name": "rule",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

# Section break (`section_break`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A decorative break, such as three asterisks, that marks a change of scene or topic.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[section_break]
Label=Section break
Description=A decorative break, such as three asterisks, that marks a change of scene or topic.
Family=layout
Since=6.0.15
Icon=asterism
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=dinkus
AttributeOptions[symbol]=dinkus;asterism;fleuron;line
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="section_break" custom:symbol="dinkus"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="section_break" symbol="dinkus"></custom>
```

An invalid value is refused; for example

```xml
<custom name="section_break" symbol="purple"></custom>
```

gives

> Custom tag 'section_break' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: dinkus, asterism, fleuron, line.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Section break**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `symbol` | select | drop-down list: dinkus, asterism, fleuron, line (default dinkus) | no |

The dialog shows these fields in this order; its screenshot (`images/section_break-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "section_break",
    "tag": "section_break",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "dinkus"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```

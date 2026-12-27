# Numbered outline (`numbered_outline`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A nested list numbered in legal or outline style, such as 1.1.2 or I. A. 1. Put a nested numbered list inside.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[numbered_outline]
Label=Numbered outline
Description=A nested list numbered in legal or outline style, such as 1.1.2 or I. A. 1.
Family=layout
Since=6.0.15
Icon=list-nested
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=legal
AttributeOptions[style]=legal;outline
AttributeLabel[style]=Numbering
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="numbered_outline"><ol><li><paragraph>Scope</paragraph><ol><li><paragraph>Terms</paragraph></li></ol></li></ol></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="numbered_outline"><ol><li><paragraph>Scope</paragraph><ol><li><paragraph>Terms</paragraph></li></ol></li></ol></custom>
```

An invalid value is refused; for example

```xml
<custom name="numbered_outline" style="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'numbered_outline' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: legal, outline.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Numbered outline**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `style` | select | drop-down list: legal, outline (default legal) | no |

The dialog shows these fields in this order; its screenshot (`images/numbered_outline-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-numbered-outline exp-tag-numbered-outline--style-legal" data-exp-tag="numbered_outline">
<ol>

<li><p>Scope</p>
<ol>

<li>Terms</li>

</ol>
</li>

</ol>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "numbered_outline",
    "tag": "numbered_outline",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "legal"
      }
    ],
    "errors": [],
    "text": "Scope Terms",
    "children": []
  }
]
```

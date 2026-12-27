# Text alignment (`text_align`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Aligns a passage to the start, center, end or both edges.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_align]
Label=Text alignment
Description=Aligns a passage to the start, center, end or both edges.
Family=layout
Since=6.0.15
Icon=text-center
CustomAttributes[]
CustomAttributes[]=alignment
AttributeType[alignment]=select
AttributeDefault[alignment]=center
AttributeOptions[alignment]=center;start;end;justify
AttributeLabel[alignment]=Alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="text_align" custom:alignment="center"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="text_align" alignment="center"><paragraph>Text</paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="text_align" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Text alignment**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `alignment` | select | drop-down list: center, start, end, justify (default center) | no |

The dialog shows these fields in this order; its screenshot (`images/text_align-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-text-align exp-tag-text-align--align-" data-exp-tag="text_align"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_align",
    "tag": "text_align",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

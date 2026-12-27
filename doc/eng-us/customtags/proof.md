# Proof (`proof`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The proof of a theorem, ended with the end-of-proof mark.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[proof]
Label=Proof
Description=The proof of a theorem, ended with the end-of-proof mark.
Family=layout
Since=6.0.15
Icon=check2-square
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="proof"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="proof"><paragraph>Text</paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="proof" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Proof**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-proof" data-exp-tag="proof"><span class="exp-tag-proof__head">Proof.</span><div class="exp-tag-proof__body"><p>Text</p></div><span class="exp-tag-proof__end" aria-label="End of proof">&#8718;</span></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "proof",
    "tag": "proof",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

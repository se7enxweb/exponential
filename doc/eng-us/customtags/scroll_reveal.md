# Scroll reveal (`scroll_reveal`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Fades or slides a block into view as the reader scrolls to it, unless the reader prefers less motion. Pure CSS: the content is always there; with reduced motion nothing moves.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[scroll_reveal]
Label=Scroll reveal
Description=Fades or slides a block into view as the reader scrolls to it, unless the reader prefers less motion.
Family=layout
Since=6.0.15
Icon=reveal
CustomAttributes[]
CustomAttributes[]=effect
AttributeType[effect]=select
AttributeDefault[effect]=fade
AttributeOptions[effect]=fade;rise;none
AttributeLabel[effect]=Effect
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="scroll_reveal" custom:effect="fade"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="scroll_reveal" effect="fade"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="scroll_reveal" effect="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'scroll_reveal' at /section/paragraph[1]/custom[1]: The attribute 'effect' must be one of: fade, rise, none.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Scroll reveal**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `effect` | select | drop-down list: fade, rise, none (default fade) | no |

The dialog shows these fields in this order; its screenshot (`images/scroll_reveal-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-fade" data-exp-tag="scroll_reveal"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "scroll_reveal",
    "tag": "scroll_reveal",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "effect",
        "type": "select",
        "value": "fade"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

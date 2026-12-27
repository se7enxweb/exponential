# Do and don't (`do_dont`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A pair of guidelines that contrasts what to do with what to avoid. It holds the tags [`guideline`](guideline.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[do_dont]
Label=Do and don't
Description=A pair of guidelines that contrasts what to do with what to avoid.
Family=layout
Since=6.0.15
Icon=check2-square
CustomAttributes[]
Contains=block
AllowedChildren[]
AllowedChildren[]=guideline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="do_dont"><paragraph><custom name="guideline" custom:kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" custom:kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="do_dont"><paragraph><custom name="guideline" kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="do_dont" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Do and don't**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "do_dont",
    "tag": "do_dont",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Write short sentences. Use jargon.",
    "children": [
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "do"
          }
        ],
        "errors": [],
        "text": "Write short sentences.",
        "children": []
      },
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "dont"
          }
        ],
        "errors": [],
        "text": "Use jargon.",
        "children": []
      }
    ]
  }
]
```

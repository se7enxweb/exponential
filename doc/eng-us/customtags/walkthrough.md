# Walkthrough (`walkthrough`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Steps shown one at a time with previous and next buttons, for guided tasks. The step number is announced politely; without JavaScript all steps are listed. It holds the tags [`step`](step.md). The module `customtags/walkthrough.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[walkthrough]
Label=Walkthrough
Description=Steps shown one at a time with previous and next buttons, for guided tasks.
Family=layout
Since=6.0.15
Icon=signpost-split
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=step
JavaScript[]
JavaScript[]=customtags/walkthrough.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="walkthrough" custom:title="Set up"><paragraph><custom name="step" custom:title="Sign in"><paragraph>Open the admin.</paragraph></custom></paragraph><paragraph><custom name="step" custom:title="Open Setup"><paragraph>Choose Setup.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="walkthrough" title="Set up"><paragraph><custom name="step" title="Sign in"><paragraph>Open the admin.</paragraph></custom></paragraph><paragraph><custom name="step" title="Open Setup"><paragraph>Choose Setup.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="walkthrough" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'walkthrough' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Walkthrough**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/walkthrough-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-walkthrough" data-exp-tag="walkthrough" data-exp-prev="Previous" data-exp-next="Next" data-exp-of="Step %current of %total" aria-labelledby="exp-tag-walkthrough-1"><p class="exp-tag-walkthrough__title" id="exp-tag-walkthrough-1">Set up</p><ol class="exp-tag-walkthrough__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Sign in</p><div class="exp-tag-step__body"><p>Open the admin.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Open Setup</p><div class="exp-tag-step__body"><p>Choose Setup.</p></div></li>
</ol></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "walkthrough",
    "tag": "walkthrough",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Set up"
      }
    ],
    "errors": [],
    "text": "Open the admin. Choose Setup.",
    "children": [
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Sign in"
          }
        ],
        "errors": [],
        "text": "Open the admin.",
        "children": []
      },
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Open Setup"
          }
        ],
        "errors": [],
        "text": "Choose Setup.",
        "children": []
      }
    ]
  }
]
```

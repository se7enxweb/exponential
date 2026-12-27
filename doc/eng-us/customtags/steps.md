# Steps (`steps`)

A block custom tag of the family layout, in the default set since 6.0.15. Numbered instructions that the reader follows in order. Put one `step` tag inside for each step; steps may contain further steps tags for sub-steps. An ordered list, so screen readers announce the number of steps. It holds the tags [`step`](step.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[steps]
Label=Steps
Description=Numbered instructions that the reader follows in order.
Family=layout
Since=6.0.15
Icon=list-ol
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=step
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=HowTo
SchemaProperty[]
SchemaProperty[name]=title
SchemaProperty[description]=@content
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="steps" custom:title="Install the package"><paragraph><custom name="step" custom:title="Download"><paragraph>Get the archive.</paragraph></custom></paragraph><paragraph><custom name="step" custom:title="Unpack"><paragraph>Unpack it into the web root.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="steps" title="Install the package"><paragraph><custom name="step" title="Download"><paragraph>Get the archive.</paragraph></custom></paragraph><paragraph><custom name="step" title="Unpack"><paragraph>Unpack it into the web root.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="steps" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'steps' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Steps**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/steps-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section><script type="application/ld+json">{"@context":"https://schema.org","@type":"HowTo","name":"Install the package","description":"Get the archive.Unpack it into the web root."}</script>
```

**E-mail**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "steps",
    "tag": "steps",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Install the package"
      }
    ],
    "errors": [],
    "text": "Get the archive. Unpack it into the web root.",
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
            "value": "Download"
          }
        ],
        "errors": [],
        "text": "Get the archive.",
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
            "value": "Unpack"
          }
        ],
        "errors": [],
        "text": "Unpack it into the web root.",
        "children": []
      }
    ]
  }
]
```

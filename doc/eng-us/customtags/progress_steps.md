# Progress steps (`progress_steps`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Shows which step of a multi-part guide or process the reader is on. The step is written out as text; the bar is decoration.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[progress_steps]
Label=Progress steps
Description=Shows which step of a multi-part guide or process the reader is on.
Family=layout
Since=6.0.15
Icon=bar-chart-steps
CustomAttributes[]
CustomAttributes[]=current
CustomAttributes[]=total
AttributeType[current]=number
AttributeRequired[current]=true
AttributeDefault[current]=1
AttributeMin[current]=1
AttributeMax[current]=20
AttributeLabel[current]=Current step
AttributeType[total]=number
AttributeRequired[total]=true
AttributeDefault[total]=3
AttributeMin[total]=2
AttributeMax[total]=20
AttributeLabel[total]=Number of steps
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="progress_steps" custom:current="1" custom:total="3"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="progress_steps" current="1" total="3"></custom>
```

An invalid value is refused; for example

```xml
<custom name="progress_steps" current="ten"></custom>
```

gives

> Custom tag 'progress_steps' at /section/paragraph[1]/custom[1]: The attribute 'current' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Progress steps**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `current` | number | number field (Current step, 1-20) | yes |
| `total` | number | number field (Number of steps, 2-20) | yes |

The dialog shows these fields in this order; its screenshot (`images/progress_steps-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "progress_steps",
    "tag": "progress_steps",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "current",
        "type": "number",
        "value": "1"
      },
      {
        "name": "total",
        "type": "number",
        "value": "3"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```

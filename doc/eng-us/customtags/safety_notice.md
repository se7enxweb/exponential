# Safety notice (`safety_notice`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A hazard notice with a signal word, the hazard, its consequence and how to avoid it. The content of the tag says how to avoid the hazard. Signal words follow ANSI Z535 and ISO 3864. The signal word is text, so the level does not depend on color.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[safety_notice]
Label=Safety notice
Description=A hazard notice with a signal word, the hazard, its consequence and how to avoid it.
Family=layout
Since=6.0.15
Icon=exclamation-triangle
CustomAttributes[]
CustomAttributes[]=signal
CustomAttributes[]=hazard
CustomAttributes[]=consequence
AttributeType[signal]=select
AttributeDefault[signal]=warning
AttributeOptions[signal]=danger;warning;caution;notice
AttributeLabel[signal]=Signal word
AttributeType[hazard]=text
AttributeRequired[hazard]=true
AttributeMax[hazard]=200
AttributeLabel[hazard]=Hazard
AttributeType[consequence]=text
AttributeMax[consequence]=300
AttributeLabel[consequence]=Consequence
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=hazard
SearchText[]=consequence
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="safety_notice" custom:signal="warning" custom:hazard="Hazard"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="safety_notice" signal="warning" hazard="Hazard"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="safety_notice" signal="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'safety_notice' at /section/paragraph[1]/custom[1]: The attribute 'signal' must be one of: danger, warning, caution, notice.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Safety notice**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `signal` | select | drop-down list: danger, warning, caution, notice (default warning) | no |
| `hazard` | text | text field (Hazard, at most 200 characters) | yes |
| `consequence` | text | text field (Consequence, at most 300 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/safety_notice-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "safety_notice",
    "tag": "safety_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "signal",
        "type": "select",
        "value": "warning"
      },
      {
        "name": "hazard",
        "type": "text",
        "value": "Hazard"
      },
      {
        "name": "consequence",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

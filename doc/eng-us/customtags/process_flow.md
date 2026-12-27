# Process flow (`process_flow`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The stages of a process shown in a row with arrows between them. It holds the tags [`process_stage`](process_stage.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[process_flow]
Label=Process flow
Description=The stages of a process shown in a row with arrows between them.
Family=layout
Since=6.0.15
Icon=diagram-3
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=process_stage
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="process_flow" custom:label="Publishing"><paragraph><custom name="process_stage" custom:title="Draft"><paragraph>Write.</paragraph></custom></paragraph><paragraph><custom name="process_stage" custom:title="Review"><paragraph>Check.</paragraph></custom></paragraph><paragraph><custom name="process_stage" custom:title="Publish"><paragraph>Release.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="process_flow" label="Publishing"><paragraph><custom name="process_stage" title="Draft"><paragraph>Write.</paragraph></custom></paragraph><paragraph><custom name="process_stage" title="Review"><paragraph>Check.</paragraph></custom></paragraph><paragraph><custom name="process_stage" title="Publish"><paragraph>Release.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="process_flow" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'process_flow' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Process flow**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/process_flow-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**E-mail**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**Print and PDF**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "process_flow",
    "tag": "process_flow",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Publishing"
      }
    ],
    "errors": [],
    "text": "Write. Check. Release.",
    "children": [
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Draft"
          }
        ],
        "errors": [],
        "text": "Write.",
        "children": []
      },
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Review"
          }
        ],
        "errors": [],
        "text": "Check.",
        "children": []
      },
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Publish"
          }
        ],
        "errors": [],
        "text": "Release.",
        "children": []
      }
    ]
  }
]
```

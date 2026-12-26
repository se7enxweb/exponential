# Decision (`decision_record`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A recorded decision with its status and date.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[decision_record]
Label=Decision
Description=A recorded decision with its status and date.
Family=layout
Since=6.0.15
Icon=decision
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=status
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[status]=select
AttributeDefault[status]=proposed
AttributeOptions[status]=proposed;accepted;rejected;superseded
AttributeLabel[status]=Status
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="decision_record" custom:title="Title" custom:status="proposed"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="decision_record" title="Title" status="proposed"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="decision_record" status="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'decision_record' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: proposed, accepted, rejected, superseded.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Decision**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |
| `status` | select | drop-down list: proposed, accepted, rejected, superseded (default proposed) | no |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/decision_record-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "decision_record",
    "tag": "decision_record",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "status",
        "type": "select",
        "value": "proposed"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

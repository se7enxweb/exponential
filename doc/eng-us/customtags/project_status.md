# Project status (`project_status`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The state of a project or work stream: on track, at risk or off track, with a summary.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[project_status]
Label=Project status
Description=The state of a project or work stream: on track, at risk or off track, with a summary.
Family=layout
Since=6.0.15
Icon=traffic-light
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=status
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[status]=select
AttributeDefault[status]=on_track
AttributeOptions[status]=on_track;at_risk;off_track;done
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
<paragraph><custom name="project_status" custom:title="Title" custom:status="on_track"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="project_status" title="Title" status="on_track"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="project_status" status="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'project_status' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: on_track, at_risk, off_track, done.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Project status**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |
| `status` | select | drop-down list: on_track, at_risk, off_track, done (default on_track) | no |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/project_status-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "project_status",
    "tag": "project_status",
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
        "value": "on_track"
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

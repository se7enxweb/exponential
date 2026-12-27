# Checklist (`checklist`)

A block custom tag of the family layout, in the default set since 6.0.15. A list of items with a mark for each that is done. It holds the tags [`checklist_item`](checklist_item.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[checklist]
Label=Checklist
Description=A list of items with a mark for each that is done.
Family=layout
Since=6.0.15
Icon=list-check
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=checklist_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="checklist" custom:title="Before launch"><paragraph><custom name="checklist_item" custom:checked="true">Backups tested</custom></paragraph><paragraph><custom name="checklist_item" custom:checked="false">DNS switched</custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="checklist" title="Before launch"><paragraph><custom name="checklist_item" checked="true">Backups tested</custom></paragraph><paragraph><custom name="checklist_item" checked="false">DNS switched</custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="checklist" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'checklist' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Checklist**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/checklist-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "checklist",
    "tag": "checklist",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Before launch"
      }
    ],
    "errors": [],
    "text": "Backups tested DNS switched",
    "children": [
      {
        "name": "checklist_item",
        "tag": "checklist_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "checked",
            "type": "boolean",
            "value": "true"
          }
        ],
        "errors": [],
        "text": "Backups tested",
        "children": []
      },
      {
        "name": "checklist_item",
        "tag": "checklist_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "checked",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "DNS switched",
        "children": []
      }
    ]
  }
]
```

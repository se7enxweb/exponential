# Checklist item (`checklist_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One item of a checklist, done or open. The state is written out for screen readers, not shown by the box alone.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[checklist_item]
Label=Checklist item
Description=One item of a checklist, done or open.
Family=layout
Since=6.0.15
Icon=check
CustomAttributes[]
CustomAttributes[]=checked
AttributeType[checked]=boolean
AttributeDefault[checked]=false
AttributeLabel[checked]=Done
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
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
<custom name="checklist_item" checked="maybe">x</custom>
```

gives

> Custom tag 'checklist_item' at /section/paragraph[1]/custom[1]: The attribute 'checked' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Checklist item**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `checked` | boolean | checkbox (Done) | no |

The dialog shows these fields in this order; its screenshot (`images/checklist_item-dialog.png`) is added once a site runs 6.0.15.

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

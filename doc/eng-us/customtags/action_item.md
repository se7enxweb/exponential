# Action item (`action_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A task from a meeting or plan, with who does it and by when.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[action_item]
Label=Action item
Description=A task from a meeting or plan, with who does it and by when.
Family=layout
Since=6.0.15
Icon=task
CustomAttributes[]
CustomAttributes[]=owner
CustomAttributes[]=due
CustomAttributes[]=done
AttributeType[owner]=text
AttributeMax[owner]=120
AttributeLabel[owner]=Responsible
AttributeType[due]=date
AttributeLabel[due]=Due
AttributeType[done]=boolean
AttributeDefault[done]=false
AttributeLabel[done]=Done
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=owner
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="action_item" custom:done="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="action_item" done="false"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="action_item" done="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'action_item' at /section/paragraph[1]/custom[1]: The attribute 'done' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Action item**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `owner` | text | text field (Responsible, at most 120 characters) | no |
| `due` | date | text field (Due) | no |
| `done` | boolean | checkbox (Done) | no |

The dialog shows these fields in this order; its screenshot (`images/action_item-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "action_item",
    "tag": "action_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "owner",
        "type": "text",
        "value": null
      },
      {
        "name": "due",
        "type": "date",
        "value": null
      },
      {
        "name": "done",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

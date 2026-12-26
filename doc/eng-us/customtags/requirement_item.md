# Requirement (`requirement_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A numbered requirement of a specification with its priority.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[requirement_item]
Label=Requirement
Description=A numbered requirement of a specification with its priority.
Family=layout
Since=6.0.15
Icon=requirement
CustomAttributes[]
CustomAttributes[]=identifier
CustomAttributes[]=priority
AttributeType[identifier]=text
AttributeRequired[identifier]=true
AttributeDefault[identifier]=REQ-1
AttributeMax[identifier]=32
AttributeValidation[identifier]=^[A-Za-z][A-Za-z0-9_.-]{0,31}$
AttributeLabel[identifier]=Identifier
AttributeType[priority]=select
AttributeDefault[priority]=must
AttributeOptions[priority]=must;should;may
AttributeLabel[priority]=Priority
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=identifier
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="requirement_item" custom:identifier="REQ-1" custom:priority="must"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="requirement_item" identifier="REQ-1" priority="must"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="requirement_item" priority="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'requirement_item' at /section/paragraph[1]/custom[1]: The attribute 'priority' must be one of: must, should, may.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Requirement**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `identifier` | text | text field (Identifier, at most 32 characters) | yes |
| `priority` | select | drop-down list: must, should, may (default must) | no |

The dialog shows these fields in this order; its screenshot (`images/requirement_item-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "requirement_item",
    "tag": "requirement_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "identifier",
        "type": "text",
        "value": "REQ-1"
      },
      {
        "name": "priority",
        "type": "select",
        "value": "must"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

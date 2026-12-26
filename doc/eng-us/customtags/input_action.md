# Input action (`input_action`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A mouse or touch action, such as right-click or swipe, written the same way everywhere.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[input_action]
Label=Input action
Description=A mouse or touch action, such as right-click or swipe, written the same way everywhere.
Family=layout
Since=6.0.15
Icon=pointer
CustomAttributes[]
CustomAttributes[]=action
AttributeType[action]=select
AttributeDefault[action]=click
AttributeOptions[action]=click;double_click;right_click;tap;long_press;swipe;drag;scroll
AttributeLabel[action]=Action
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="input_action" custom:action="click"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="input_action" action="click"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="input_action" action="purple">x</custom>
```

gives

> Custom tag 'input_action' at /section/paragraph[1]/custom[1]: The attribute 'action' must be one of: click, double_click, right_click, tap, long_press, swipe, drag, scroll.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Input action**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `action` | select | drop-down list: click, double_click, right_click, tap, long_press, swipe, drag, scroll (default click) | no |

The dialog shows these fields in this order; its screenshot (`images/input_action-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-input-action exp-tag-input-action--action-click" data-exp-tag="input_action">Click</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "input_action",
    "tag": "input_action",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "action",
        "type": "select",
        "value": "click"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```

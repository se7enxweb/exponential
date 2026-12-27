# Content switch (`content_switch`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert. A real radio group in a fieldset; without JavaScript every version is shown with its title. It holds the tags [`content_option`](content_option.md). The module `customtags/content_switch.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[content_switch]
Label=Content switch
Description=Lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert.
Family=layout
Since=6.0.15
Icon=toggles
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Version
AttributeMax[label]=80
AttributeLabel[label]=Choice label
Contains=block
AllowedChildren[]
AllowedChildren[]=content_option
JavaScript[]
JavaScript[]=customtags/content_switch.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="content_switch" custom:label="Units"><paragraph><custom name="content_option" custom:title="Metric"><paragraph>2 km</paragraph></custom></paragraph><paragraph><custom name="content_option" custom:title="Imperial"><paragraph>1.2 miles</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="content_switch" label="Units"><paragraph><custom name="content_option" title="Metric"><paragraph>2 km</paragraph></custom></paragraph><paragraph><custom name="content_option" title="Imperial"><paragraph>1.2 miles</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="content_switch" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'content_switch' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Content switch**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Choice label, at most 80 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/content_switch-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "content_switch",
    "tag": "content_switch",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Units"
      }
    ],
    "errors": [],
    "text": "2 km 1.2 miles",
    "children": [
      {
        "name": "content_option",
        "tag": "content_option",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Metric"
          }
        ],
        "errors": [],
        "text": "2 km",
        "children": []
      },
      {
        "name": "content_option",
        "tag": "content_option",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Imperial"
          }
        ],
        "errors": [],
        "text": "1.2 miles",
        "children": []
      }
    ]
  }
]
```

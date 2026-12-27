# Tabs (`tabs`)

A block custom tag of the family layout, in the default set since 6.0.15. Panels of content of which the reader sees one at a time, chosen by tabs. Tabs follow the ARIA tabs pattern (arrow keys, Home, End). Without JavaScript every panel is shown with its heading. It holds the tags [`tab_panel`](tab_panel.md). The module `customtags/tabs.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[tabs]
Label=Tabs
Description=Panels of content of which the reader sees one at a time, chosen by tabs.
Family=layout
Since=6.0.15
Icon=segmented-nav
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=tab_panel
JavaScript[]
JavaScript[]=customtags/tabs.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="tabs" custom:label="Install"><paragraph><custom name="tab_panel" custom:title="Linux"><paragraph>apt install ...</paragraph></custom></paragraph><paragraph><custom name="tab_panel" custom:title="Windows"><paragraph>Run the installer.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="tabs" label="Install"><paragraph><custom name="tab_panel" title="Linux"><paragraph>apt install ...</paragraph></custom></paragraph><paragraph><custom name="tab_panel" title="Windows"><paragraph>Run the installer.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="tabs" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'tabs' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Tabs**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/tabs-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "tabs",
    "tag": "tabs",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Install"
      }
    ],
    "errors": [],
    "text": "apt install ... Run the installer.",
    "children": [
      {
        "name": "tab_panel",
        "tag": "tab_panel",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Linux"
          }
        ],
        "errors": [],
        "text": "apt install ...",
        "children": []
      },
      {
        "name": "tab_panel",
        "tag": "tab_panel",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Windows"
          }
        ],
        "errors": [],
        "text": "Run the installer.",
        "children": []
      }
    ]
  }
]
```

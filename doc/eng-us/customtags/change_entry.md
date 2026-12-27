# Change entry (`change_entry`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One entry of a change log: added, updated, removed, renamed, fixed or security.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[change_entry]
Label=Change entry
Description=One entry of a change log: added, updated, removed, renamed, fixed or security.
Family=layout
Since=6.0.15
Icon=clock-history
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=version
AttributeType[kind]=select
AttributeDefault[kind]=added
AttributeOptions[kind]=added;updated;removed;renamed;fixed;security
AttributeLabel[kind]=Kind
AttributeType[version]=text
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="change_log" custom:version="6.0.15" custom:date="2026-12-26"><paragraph><custom name="change_entry" custom:kind="added"><paragraph>The custom tag library.</paragraph></custom></paragraph><paragraph><custom name="change_entry" custom:kind="fixed"><paragraph>A typo.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="change_log" version="6.0.15" date="2026-12-26"><paragraph><custom name="change_entry" kind="added"><paragraph>The custom tag library.</paragraph></custom></paragraph><paragraph><custom name="change_entry" kind="fixed"><paragraph>A typo.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="change_entry" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'change_entry' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: added, updated, removed, renamed, fixed, security.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Change entry**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: added, updated, removed, renamed, fixed, security (default added) | no |
| `version` | text | text field (Version, at most 32 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/change_entry-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "change_log",
    "tag": "change_log",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "version",
        "type": "text",
        "value": "6.0.15"
      },
      {
        "name": "date",
        "type": "date",
        "value": "2026-12-26"
      }
    ],
    "errors": [],
    "text": "The custom tag library. A typo.",
    "children": [
      {
        "name": "change_entry",
        "tag": "change_entry",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "added"
          },
          {
            "name": "version",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "The custom tag library.",
        "children": []
      },
      {
        "name": "change_entry",
        "tag": "change_entry",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "fixed"
          },
          {
            "name": "version",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "A typo.",
        "children": []
      }
    ]
  }
]
```

# Guideline (`guideline`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One recommendation marked as do, don't or caution. The kind is written out as a word, not shown by color alone.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[guideline]
Label=Guideline
Description=One recommendation marked as do, don't or caution.
Family=layout
Since=6.0.15
Icon=guideline
CustomAttributes[]
CustomAttributes[]=kind
AttributeType[kind]=select
AttributeDefault[kind]=do
AttributeOptions[kind]=do;dont;caution
AttributeLabel[kind]=Kind
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="do_dont"><paragraph><custom name="guideline" custom:kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" custom:kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="do_dont"><paragraph><custom name="guideline" kind="do"><paragraph>Write short sentences.</paragraph></custom></paragraph><paragraph><custom name="guideline" kind="dont"><paragraph>Use jargon.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="guideline" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'guideline' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: do, dont, caution.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Guideline**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: do, dont, caution (default do) | no |

The dialog shows these fields in this order; its screenshot (`images/guideline-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-do-dont" data-exp-tag="do_dont">
<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-do" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Do</p><div class="exp-tag-guideline__body"><p>Write short sentences.</p></div></div>

<div class="exp-tag exp-tag-guideline exp-tag-guideline--kind-dont" data-exp-tag="guideline"><p class="exp-tag-guideline__title">Don’t</p><div class="exp-tag-guideline__body"><p>Use jargon.</p></div></div>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "do_dont",
    "tag": "do_dont",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Write short sentences. Use jargon.",
    "children": [
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "do"
          }
        ],
        "errors": [],
        "text": "Write short sentences.",
        "children": []
      },
      {
        "name": "guideline",
        "tag": "guideline",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "dont"
          }
        ],
        "errors": [],
        "text": "Use jargon.",
        "children": []
      }
    ]
  }
]
```

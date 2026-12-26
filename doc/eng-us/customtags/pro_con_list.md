# Pros or cons list (`pro_con_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The list of advantages or of disadvantages in a pros and cons tag.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[pro_con_list]
Label=Pros or cons list
Description=The list of advantages or of disadvantages in a pros and cons tag.
Family=layout
Since=6.0.15
Icon=list-check
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=title
AttributeType[kind]=select
AttributeDefault[kind]=pro
AttributeOptions[kind]=pro;con
AttributeLabel[kind]=Kind
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="pros_cons" custom:title="Static cache"><paragraph><custom name="pro_con_list" custom:kind="pro"><ul><li><paragraph>Fast</paragraph></li></ul></custom></paragraph><paragraph><custom name="pro_con_list" custom:kind="con"><ul><li><paragraph>Stale pages</paragraph></li></ul></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="pros_cons" title="Static cache"><paragraph><custom name="pro_con_list" kind="pro"><ul><li><paragraph>Fast</paragraph></li></ul></custom></paragraph><paragraph><custom name="pro_con_list" kind="con"><ul><li><paragraph>Stale pages</paragraph></li></ul></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="pro_con_list" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'pro_con_list' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: pro, con.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Pros or cons list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: pro, con (default pro) | no |
| `title` | text | text field (Title, at most 80 characters) | no |

- `title`: Default: "Pros" or "Cons".

The dialog shows these fields in this order; its screenshot (`images/pro_con_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons" aria-labelledby="exp-tag-pros_cons-1"><p class="exp-tag-pros-cons__title" id="exp-tag-pros_cons-1">Static cache</p><div class="exp-tag-pros-cons__body">
<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-pro" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Pros</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Fast</li>

</ul>
</div></div>

<div class="exp-tag exp-tag-pro-con-list exp-tag-pro-con-list--kind-con" data-exp-tag="pro_con_list"><p class="exp-tag-pro-con-list__title">Cons</p><div class="exp-tag-pro-con-list__body">
<ul>

<li>Stale pages</li>

</ul>
</div></div>
</div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "pros_cons",
    "tag": "pros_cons",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Static cache"
      }
    ],
    "errors": [],
    "text": "Fast Stale pages",
    "children": [
      {
        "name": "pro_con_list",
        "tag": "pro_con_list",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "pro"
          },
          {
            "name": "title",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Fast",
        "children": []
      },
      {
        "name": "pro_con_list",
        "tag": "pro_con_list",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "con"
          },
          {
            "name": "title",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Stale pages",
        "children": []
      }
    ]
  }
]
```

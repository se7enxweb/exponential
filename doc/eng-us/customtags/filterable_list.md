# Filterable list (`filterable_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A long list with a search field that shows only the items that match what the reader types. Put a bulleted or numbered list inside. The module `customtags/filterable_list.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[filterable_list]
Label=Filterable list
Description=A long list with a search field that shows only the items that match what the reader types.
Family=layout
Since=6.0.15
Icon=filter
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Field label
Contains=block
JavaScript[]
JavaScript[]=customtags/filterable_list.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="filterable_list"><ul><li><paragraph>Apple</paragraph></li><li><paragraph>Banana</paragraph></li></ul></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="filterable_list"><ul><li><paragraph>Apple</paragraph></li><li><paragraph>Banana</paragraph></li></ul></custom>
```

An invalid value is refused; for example

```xml
<custom name="filterable_list" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'filterable_list' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Filterable list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Field label, at most 60 characters) | no |

- `label`: Default: "Filter".

The dialog shows these fields in this order; its screenshot (`images/filterable_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "filterable_list",
    "tag": "filterable_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Apple Banana",
    "children": []
  }
]
```

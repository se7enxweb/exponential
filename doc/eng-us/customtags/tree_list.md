# Tree list (`tree_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A nested list drawn as a tree, such as a folder structure or a hierarchy. Put a nested bulleted list inside.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[tree_list]
Label=Tree list
Description=A nested list drawn as a tree, such as a folder structure or a hierarchy.
Family=layout
Since=6.0.15
Icon=tree
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="tree_list" custom:label="Folders"><ul><li><paragraph>design</paragraph><ul><li><paragraph>standard</paragraph></li></ul></li></ul></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="tree_list" label="Folders"><ul><li><paragraph>design</paragraph><ul><li><paragraph>standard</paragraph></li></ul></li></ul></custom>
```

An invalid value is refused; for example

```xml
<custom name="tree_list" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'tree_list' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Tree list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/tree_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list" role="group" aria-label="Folders">
<ul>

<li><p>design</p>
<ul>

<li>standard</li>

</ul>
</li>

</ul>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "tree_list",
    "tag": "tree_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Folders"
      }
    ],
    "errors": [],
    "text": "design standard",
    "children": []
  }
]
```

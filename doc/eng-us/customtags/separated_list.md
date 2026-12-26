# Inline list (`separated_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short list shown on one line with separators, such as "Home · About · Contact". Put a bulleted list inside.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[separated_list]
Label=Inline list
Description=A short list shown on one line with separators, such as "Home · About · Contact".
Family=layout
Since=6.0.15
Icon=inline-list
CustomAttributes[]
CustomAttributes[]=separator
AttributeType[separator]=select
AttributeDefault[separator]=dot
AttributeOptions[separator]=dot;bar;slash;comma
AttributeLabel[separator]=Separator
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="separated_list"><ul><li><paragraph>Home</paragraph></li><li><paragraph>About</paragraph></li></ul></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="separated_list"><ul><li><paragraph>Home</paragraph></li><li><paragraph>About</paragraph></li></ul></custom>
```

An invalid value is refused; for example

```xml
<custom name="separated_list" separator="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'separated_list' at /section/paragraph[1]/custom[1]: The attribute 'separator' must be one of: dot, bar, slash, comma.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Inline list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `separator` | select | drop-down list: dot, bar, slash, comma (default dot) | no |

The dialog shows these fields in this order; its screenshot (`images/separated_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-dot" data-exp-tag="separated_list">
<ul>

<li>Home</li>

<li>About</li>

</ul>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "separated_list",
    "tag": "separated_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "separator",
        "type": "select",
        "value": "dot"
      }
    ],
    "errors": [],
    "text": "Home About",
    "children": []
  }
]
```

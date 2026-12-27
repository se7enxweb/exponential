# Jump links (`jump_links`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short list of links to sections further down the page. Put a list of links to anchors or headings inside.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[jump_links]
Label=Jump links
Description=A short list of links to sections further down the page.
Family=layout
Since=6.0.15
Icon=box-arrow-in-down
CustomAttributes[]
CustomAttributes[]=title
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
<paragraph><custom name="jump_links"><ul><li><paragraph><link url="#install">Install</link></paragraph></li></ul></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="jump_links"><ul><li><paragraph><link url="#install">Install</link></paragraph></li></ul></custom>
```

An invalid value is refused; for example

```xml
<custom name="jump_links" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'jump_links' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Jump links**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 80 characters) | no |

- `title`: Default: "On this page".

The dialog shows these fields in this order; its screenshot (`images/jump_links-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**E-mail**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**Print and PDF**

```html
<nav class="exp-tag exp-tag-jump-links" data-exp-tag="jump_links" aria-labelledby="exp-tag-jump_links-1"><p class="exp-tag-jump-links__title" id="exp-tag-jump_links-1">On this page</p><div class="exp-tag-jump-links__body">
<ul>

<li><a href="/" target="_self">Install</a></li>

</ul>
</div></nav>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "jump_links",
    "tag": "jump_links",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Install",
    "children": []
  }
]
```

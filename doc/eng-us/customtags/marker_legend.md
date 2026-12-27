# Marker legend (`marker_legend`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Explains the numbered markers of a picture or code example, one line per number. Put a numbered list inside; item 1 explains marker 1 and so on.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[marker_legend]
Label=Marker legend
Description=Explains the numbered markers of a picture or code example, one line per number.
Family=layout
Since=6.0.15
Icon=palette
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="marker_legend"><ol><li><paragraph>The menu</paragraph></li><li><paragraph>The search field</paragraph></li></ol></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="marker_legend"><ol><li><paragraph>The menu</paragraph></li><li><paragraph>The search field</paragraph></li></ol></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="marker_legend" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Marker legend**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "marker_legend",
    "tag": "marker_legend",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "The menu The search field",
    "children": []
  }
]
```

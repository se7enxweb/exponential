# Highlight (`highlight`)

An inline custom tag of the family layout, in the default set since 6.0.15. Marks a passage as relevant, like a highlighter pen.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[highlight]
Label=Highlight
Description=Marks a passage as relevant, like a highlighter pen.
Family=layout
Since=6.0.15
Icon=highlighter
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=color
AttributeType[color]=color
AttributeDefault[color]=warning
AttributeLabel[color]=Color
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="highlight" custom:color="warning">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="highlight" color="warning">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="highlight" color="purple">x</custom>
```

gives

> Custom tag 'highlight' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Highlight**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `color` | color | drop-down list (Color) | no |

The dialog shows these fields in this order; its screenshot (`images/highlight-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**E-mail**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**Print and PDF**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "highlight",
    "tag": "highlight",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "warning"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

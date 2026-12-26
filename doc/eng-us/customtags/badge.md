# Badge (`badge`)

An inline custom tag of the family layout, in the default set since 6.0.15. A small label such as "New", "Beta" or a count.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[badge]
Label=Badge
Description=A small label such as "New", "Beta" or a count.
Family=layout
Since=6.0.15
Icon=badge
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=color
CustomAttributes[]=variant
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
AttributeType[variant]=select
AttributeDefault[variant]=soft
AttributeOptions[variant]=soft;solid;outline
AttributeLabel[variant]=Style
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="badge" custom:color="neutral" custom:variant="soft">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="badge" color="neutral" variant="soft">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="badge" variant="purple">x</custom>
```

gives

> Custom tag 'badge' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: soft, solid, outline.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Badge**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `color` | color | drop-down list (Color) | no |
| `variant` | select | drop-down list: soft, solid, outline (default soft) | no |

The dialog shows these fields in this order; its screenshot (`images/badge-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-badge exp-tag-badge--color-neutral exp-tag-badge--soft" data-exp-tag="badge">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "badge",
    "tag": "badge",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      },
      {
        "name": "variant",
        "type": "select",
        "value": "soft"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

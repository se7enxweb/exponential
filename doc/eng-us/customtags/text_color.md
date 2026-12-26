# Colored text (`text_color`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Text in one of the design colors, for emphasis that matches the site. Color must not be the only way to carry meaning (WCAG 1.4.1); use it together with words.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_color]
Label=Colored text
Description=Text in one of the design colors, for emphasis that matches the site.
Family=layout
Since=6.0.15
Icon=text-color
CustomAttributes[]
CustomAttributes[]=color
AttributeType[color]=color
AttributeDefault[color]=accent
AttributeLabel[color]=Color
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="text_color" custom:color="accent">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="text_color" color="accent">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="text_color" color="purple">x</custom>
```

gives

> Custom tag 'text_color' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Colored text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `color` | color | drop-down list (Color) | no |

The dialog shows these fields in this order; its screenshot (`images/text_color-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-accent" data-exp-tag="text_color">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_color",
    "tag": "text_color",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

# Emoji (`emoji`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An emoji or symbol with a text alternative that screen readers announce instead of the character. An image role with the text alternative as its name.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[emoji]
Label=Emoji
Description=An emoji or symbol with a text alternative that screen readers announce instead of the character.
Family=layout
Since=6.0.15
Icon=emoji-smile
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Text alternative
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>Ready for launch <custom name="emoji" custom:label="rocket">🚀</custom>.</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>Ready for launch <custom name="emoji" label="rocket">🚀</custom>.</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="emoji" label="xxxxxxxxxxxx...">x</custom>  <!-- 90 characters -->
```

gives

> Custom tag 'emoji' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Emoji**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Text alternative, at most 80 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/emoji-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**E-mail**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**Print and PDF**

```html
<p>Ready for launch 
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="rocket">🚀</span>
.</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "emoji",
    "tag": "emoji",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "rocket"
      }
    ],
    "errors": [],
    "text": "🚀",
    "children": []
  }
]
```

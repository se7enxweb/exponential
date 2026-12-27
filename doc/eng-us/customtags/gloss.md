# Gloss (`gloss`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A word followed by its meaning in quotation marks, as in language teaching.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[gloss]
Label=Gloss
Description=A word followed by its meaning in quotation marks, as in language teaching.
Family=layout
Since=6.0.15
Icon=chat-left-text
CustomAttributes[]
CustomAttributes[]=meaning
AttributeType[meaning]=text
AttributeRequired[meaning]=true
AttributeDefault[meaning]=meaning
AttributeMax[meaning]=200
AttributeLabel[meaning]=Meaning
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=meaning
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="gloss" custom:meaning="meaning">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="gloss" meaning="meaning">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="gloss" meaning="xxxxxxxxxxxx...">x</custom>  <!-- 210 characters -->
```

gives

> Custom tag 'gloss' at /section/paragraph[1]/custom[1]: The attribute 'meaning' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Gloss**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `meaning` | text | text field (Meaning, at most 200 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/gloss-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "gloss",
    "tag": "gloss",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "meaning",
        "type": "text",
        "value": "meaning"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

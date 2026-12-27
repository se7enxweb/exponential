# Foreign phrase (`foreign_phrase`)

An inline custom tag of the family layout, in the default set since 6.0.15. A word or phrase in another language, so screen readers pronounce it correctly. Meets WCAG 3.1.2 (language of parts).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[foreign_phrase]
Label=Foreign phrase
Description=A word or phrase in another language, so screen readers pronounce it correctly.
Family=layout
Since=6.0.15
Icon=translate
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=lang
CustomAttributes[]=italic
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=en
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
AttributeType[italic]=boolean
AttributeDefault[italic]=true
AttributeLabel[italic]=In italics
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="foreign_phrase" custom:lang="en" custom:italic="true">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="foreign_phrase" lang="en" italic="true">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="foreign_phrase" italic="maybe">x</custom>
```

gives

> Custom tag 'foreign_phrase' at /section/paragraph[1]/custom[1]: The attribute 'italic' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Foreign phrase**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lang` | text | text field (Language code, at most 35 characters) | yes |
| `italic` | boolean | checkbox (In italics) | no |

- `lang`: A language code such as fr, de or pt-BR.

The dialog shows these fields in this order; its screenshot (`images/foreign_phrase-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "foreign_phrase",
    "tag": "foreign_phrase",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "en"
      },
      {
        "name": "italic",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

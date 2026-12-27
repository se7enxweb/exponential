# Transliteration (`transliteration`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A word in Latin letters that comes from another script, with that script's language.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[transliteration]
Label=Transliteration
Description=A word in Latin letters that comes from another script, with that script's language.
Family=layout
Since=6.0.15
Icon=alphabet-uppercase
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=ru-Latn
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}-Latn$
AttributeLabel[lang]=Language code
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="transliteration" custom:lang="ru-Latn">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="transliteration" lang="ru-Latn">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="transliteration" lang="xxxxxxxxxxxx...">x</custom>  <!-- 45 characters -->
```

gives

> Custom tag 'transliteration' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Transliteration**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lang` | text | text field (Language code, at most 35 characters) | yes |

- `lang`: A language code ending in -Latn, such as ru-Latn.

The dialog shows these fields in this order; its screenshot (`images/transliteration-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**E-mail**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**Print and PDF**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "transliteration",
    "tag": "transliteration",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "ru-Latn"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

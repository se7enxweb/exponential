# Pronunciation (`pronunciation`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. How a word is pronounced, in IPA or a simple respelling, after the word.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[pronunciation]
Label=Pronunciation
Description=How a word is pronounced, in IPA or a simple respelling, after the word.
Family=layout
Since=6.0.15
Icon=pronounce
CustomAttributes[]
CustomAttributes[]=ipa
AttributeType[ipa]=text
AttributeRequired[ipa]=true
AttributeDefault[ipa]=a
AttributeMax[ipa]=120
AttributeLabel[ipa]=Pronunciation
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="pronunciation" custom:ipa="a">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="pronunciation" ipa="a">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="pronunciation" ipa="xxxxxxxxxxxx...">x</custom>  <!-- 130 characters -->
```

gives

> Custom tag 'pronunciation' at /section/paragraph[1]/custom[1]: The attribute 'ipa' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Pronunciation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `ipa` | text | text field (Pronunciation, at most 120 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/pronunciation-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-pronunciation" data-exp-tag="pronunciation">Text <span class="exp-tag-pronunciation__ipa">/a/</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "pronunciation",
    "tag": "pronunciation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "ipa",
        "type": "text",
        "value": "a"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

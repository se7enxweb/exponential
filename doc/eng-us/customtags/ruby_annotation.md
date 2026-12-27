# Ruby annotation (`ruby_annotation`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A small reading aid above characters, such as furigana for Japanese kanji.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[ruby_annotation]
Label=Ruby annotation
Description=A small reading aid above characters, such as furigana for Japanese kanji.
Family=layout
Since=6.0.15
Icon=translate
CustomAttributes[]
CustomAttributes[]=reading
AttributeType[reading]=text
AttributeRequired[reading]=true
AttributeDefault[reading]=a
AttributeMax[reading]=120
AttributeLabel[reading]=Reading
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=reading
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="ruby_annotation" custom:reading="a">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="ruby_annotation" reading="a">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="ruby_annotation" reading="xxxxxxxxxxxx...">x</custom>  <!-- 130 characters -->
```

gives

> Custom tag 'ruby_annotation' at /section/paragraph[1]/custom[1]: The attribute 'reading' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Ruby annotation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `reading` | text | text field (Reading, at most 120 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/ruby_annotation-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**E-mail**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**Print and PDF**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "ruby_annotation",
    "tag": "ruby_annotation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "reading",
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

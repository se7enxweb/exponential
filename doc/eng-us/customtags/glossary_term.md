# Defined term (`glossary_term`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The place where a term is defined, with a short definition for readers and search engines.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[glossary_term]
Label=Defined term
Description=The place where a term is defined, with a short definition for readers and search engines.
Family=layout
Since=6.0.15
Icon=journal-text
CustomAttributes[]
CustomAttributes[]=definition
CustomAttributes[]=url
AttributeType[definition]=text
AttributeMax[definition]=300
AttributeLabel[definition]=Definition
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=DefinedTerm
SchemaProperty[]
SchemaProperty[name]=@content
SchemaProperty[description]=definition
SchemaProperty[url]=url
SearchText[]
SearchText[]=definition
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="glossary_term">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="glossary_term">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="glossary_term" definition="xxxxxxxxxxxx...">x</custom>  <!-- 310 characters -->
```

gives

> Custom tag 'glossary_term' at /section/paragraph[1]/custom[1]: The attribute 'definition' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Defined term**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `definition` | text | text field (Definition, at most 300 characters) | no |
| `url` | text | text field (Address) | no |

The dialog shows these fields in this order; its screenshot (`images/glossary_term-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn><script type="application/ld+json">{"@context":"https://schema.org","@type":"DefinedTerm","name":"Text"}</script>
 B</p>
```

**E-mail**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn>
 B</p>
```

**Print and PDF**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "glossary_term",
    "tag": "glossary_term",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "definition",
        "type": "text",
        "value": null
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

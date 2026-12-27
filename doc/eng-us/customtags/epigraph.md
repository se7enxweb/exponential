# Epigraph (`epigraph`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short quotation at the start of a text or chapter that sets its theme.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[epigraph]
Label=Epigraph
Description=A short quotation at the start of a text or chapter that sets its theme.
Family=layout
Since=6.0.15
Icon=chat-square-quote
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=source
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[source]=text
AttributeMax[source]=160
AttributeLabel[source]=Source
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=Quotation
SchemaProperty[]
SchemaProperty[text]=@content
SchemaProperty[creator]=author
SearchText[]
SearchText[]=author
SearchText[]=source
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="epigraph"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="epigraph"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="epigraph" author="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'epigraph' at /section/paragraph[1]/custom[1]: The attribute 'author' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Epigraph**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `author` | text | text field (Author, at most 120 characters) | no |
| `source` | text | text field (Source, at most 160 characters) | no |

- `source`: The work the quotation comes from.

The dialog shows these fields in this order; its screenshot (`images/epigraph-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure><script type="application/ld+json">{"@context":"https://schema.org","@type":"Quotation","text":"Text"}</script>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "epigraph",
    "tag": "epigraph",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
        "type": "text",
        "value": null
      },
      {
        "name": "source",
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

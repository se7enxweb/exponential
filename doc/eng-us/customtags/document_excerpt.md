# Document excerpt (`document_excerpt`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An excerpt reproduced from a document, letter or record, with its source.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[document_excerpt]
Label=Document excerpt
Description=An excerpt reproduced from a document, letter or record, with its source.
Family=layout
Since=6.0.15
Icon=file-earmark-text
CustomAttributes[]
CustomAttributes[]=source
CustomAttributes[]=url
AttributeType[source]=text
AttributeMax[source]=200
AttributeLabel[source]=Source
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=source
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="document_excerpt"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="document_excerpt"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="document_excerpt" source="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 characters -->
```

gives

> Custom tag 'document_excerpt' at /section/paragraph[1]/custom[1]: The attribute 'source' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Document excerpt**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `source` | text | text field (Source, at most 200 characters) | no |
| `url` | text | text field (Address) | no |

The dialog shows these fields in this order; its screenshot (`images/document_excerpt-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "document_excerpt",
    "tag": "document_excerpt",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "source",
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

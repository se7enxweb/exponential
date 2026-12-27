# Pull quote (`pull_quote`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A striking sentence from the text, repeated in large type to catch the eye. Hidden from screen readers (`aria-hidden`), because the sentence is already in the text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[pull_quote]
Label=Pull quote
Description=A striking sentence from the text, repeated in large type to catch the eye.
Family=layout
Since=6.0.15
Icon=chat-square-quote
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=alignment
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[alignment]=select
AttributeDefault[alignment]=center
AttributeOptions[alignment]=center;start;end
AttributeLabel[alignment]=Alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=Quotation
SchemaProperty[]
SchemaProperty[text]=@content
SchemaProperty[creator]=author
SearchText[]
SearchText[]=author
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="pull_quote" custom:alignment="center"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="pull_quote" alignment="center"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="pull_quote" author="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'pull_quote' at /section/paragraph[1]/custom[1]: The attribute 'author' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Pull quote**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `author` | text | text field (Author, at most 120 characters) | no |
| `alignment` | select | drop-down list: center, start, end (default center) | no |

The dialog shows these fields in this order; its screenshot (`images/pull_quote-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure><script type="application/ld+json">{"@context":"https://schema.org","@type":"Quotation","text":"Text"}</script>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "pull_quote",
    "tag": "pull_quote",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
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

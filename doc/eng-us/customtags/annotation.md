# Annotation (`annotation`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A marked passage with a short comment attached to it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[annotation]
Label=Annotation
Description=A marked passage with a short comment attached to it.
Family=layout
Since=6.0.15
Icon=chat-left-text
CustomAttributes[]
CustomAttributes[]=note
AttributeType[note]=text
AttributeRequired[note]=true
AttributeDefault[note]=Note
AttributeMax[note]=300
AttributeLabel[note]=Comment
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=note
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="annotation" custom:note="Note">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="annotation" note="Note">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="annotation" note="xxxxxxxxxxxx...">x</custom>  <!-- 310 characters -->
```

gives

> Custom tag 'annotation' at /section/paragraph[1]/custom[1]: The attribute 'note' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Annotation**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `note` | text | text field (Comment, at most 300 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/annotation-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-annotation" data-exp-tag="annotation"><mark class="exp-tag-annotation__text">Text</mark><span class="exp-tag-annotation__note" role="note"> (Note)</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "annotation",
    "tag": "annotation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "note",
        "type": "text",
        "value": "Note"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

# Lyrics with chords (`chord_lyrics`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Song lyrics with chord names above the words, kept in their columns.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[chord_lyrics]
Label=Lyrics with chords
Description=Song lyrics with chord names above the words, kept in their columns.
Family=layout
Since=6.0.15
Icon=music-note
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="chord_lyrics" custom:title="Title">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="chord_lyrics" title="Title">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="chord_lyrics" title="xxxxxxxxxxxx...">x</custom>  <!-- 170 characters -->
```

gives

> Custom tag 'chord_lyrics' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Lyrics with chords**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/chord_lyrics-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics"><figcaption class="exp-tag-chord-lyrics__title">Title</figcaption><pre class="exp-tag-chord-lyrics__pre">Text</pre></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "chord_lyrics",
    "tag": "chord_lyrics",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```

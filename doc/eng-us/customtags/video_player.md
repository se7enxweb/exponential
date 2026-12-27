# Video player (`video_player`)

A block custom tag of the family media, in the default set since 6.0.15. A YouTube or Vimeo video behind the consent facade: the page loads nothing from the provider until the reader chooses to, and a plain link to the video works without JavaScript. Its schema.org `VideoObject` goes into the page as JSON-LD. E-mail and print get the static fallback: a link and the caption.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md).

## Definition

```ini
[video_player]
Label=Video player
Description=A YouTube or Vimeo video that loads only after the reader chose to, with a link that works without JavaScript.
Family=media
Since=6.0.15
Icon=film
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=url
CustomAttributes[]=title
CustomAttributes[]=start
AttributeType[url]=url
AttributeRequired[url]=true
AttributeSchemes[url]=https
AttributeLabel[url]=Video address
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Title
AttributeType[start]=number
AttributeMin[start]=0
AttributeMax[start]=86400
AttributeLabel[start]=Start at (seconds)
Contains=block
Interactive=true
Consent=video
JavaScript[]
JavaScript[]=customtags/exp-consent-facade.js
SchemaType=VideoObject
SchemaProperty[]
SchemaProperty[name]=title
SchemaProperty[description]=@content
SchemaProperty[embedUrl]=@frame
SchemaProperty[url]=@link
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="video_player" custom:start="30" custom:title="Product tour" custom:url="https://youtu.be/dQw4w9WgXcQ"><paragraph>A two-minute tour.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="video_player" url="https://youtu.be/dQw4w9WgXcQ" title="Product tour" start="30"><paragraph>A two-minute tour.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="video_player" url="javascript:alert(1)" title="X" start="ten"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'url' is not an allowed address.
>
> Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'start' must be a number.

## Inserting it with the online editor

1. Place the cursor where the section goes.
2. Choose the custom tag button of the toolbar, then **Video player**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `url` | url | link field (https, YouTube or Vimeo address) | yes |
| `title` | text | text field (at most 200 characters) | yes |
| `start` | number | number field (0 to 86400 seconds) | no |

The dialog shows these fields in this order; its screenshot (`images/video_player-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-consent" data-exp-tag="video_player"><div class="exp-tag-consent__placeholder" data-exp-consent-frame="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&amp;start=30" data-exp-consent-title="Product tour" data-exp-consent-provider="youtube">
<p class="exp-tag-consent__notice">This content is hosted by YouTube. When you load it, YouTube receives data about your visit.</p>
<button type="button" class="exp-tag-consent__load" hidden>Load from YouTube</button>
<a class="exp-tag-consent__link" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s" rel="noopener noreferrer">Product tour (YouTube)</a>
</div><figcaption class="exp-tag-consent__caption"><p>A two-minute tour.</p></figcaption></figure>
```

**E-mail**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="video_player"><p class="exp-tag-fallback__link"><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s">Product tour</a> (YouTube)</p><p>A two-minute tour.</p>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="video_player"><p class="exp-tag-fallback__link"><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s">Product tour</a> (YouTube)</p><p>A two-minute tour.</p>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "video_player",
    "tag": "video_player",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "url",
        "type": "url",
        "value": "https://youtu.be/dQw4w9WgXcQ"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Product tour"
      },
      {
        "name": "start",
        "type": "number",
        "value": "30"
      }
    ],
    "errors": [],
    "text": "A two-minute tour.",
    "children": []
  }
]
```

# Videoplayer (`video_player`)

Ein Block-Custom-Tag der Familie media, seit 6.0.15 in der Standardauswahl. Ein YouTube- oder Vimeo-Video hinter der Einwilligungsfassade: Die Seite lädt nichts vom Anbieter, bis der Leser es wählt, und ein einfacher Link zum Video funktioniert ohne JavaScript. Sein schema.org-`VideoObject` kommt als JSON-LD in die Seite. E-Mail und Druck erhalten die statische Ersatzform: einen Link und die Bildunterschrift.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md).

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

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="video_player" custom:start="30" custom:title="Product tour" custom:url="https://youtu.be/dQw4w9WgXcQ"><paragraph>A two-minute tour.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="video_player" url="https://youtu.be/dQw4w9WgXcQ" title="Product tour" start="30"><paragraph>A two-minute tour.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="video_player" url="javascript:alert(1)" title="X" start="ten"><paragraph>x</paragraph></custom>
```

ergibt

> Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'url' is not an allowed address.
>
> Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'start' must be a number.

Auf Deutsch:

> Custom Tag 'video_player' an /section/paragraph[1]/custom[1]: Das Attribut „url“ ist keine erlaubte Adresse.
>
> Custom Tag 'video_player' an /section/paragraph[1]/custom[1]: Das Attribut „start“ muss eine Zahl sein.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Video player**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `url` | url | Linkfeld (https, YouTube- oder Vimeo-Adresse) | ja |
| `title` | text | Textfeld (höchstens 200 Zeichen) | ja |
| `start` | number | Zahlenfeld (0 bis 86400 Sekunden) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/video_player-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-consent" data-exp-tag="video_player"><div class="exp-tag-consent__placeholder" data-exp-consent-frame="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&amp;start=30" data-exp-consent-title="Product tour" data-exp-consent-provider="youtube">
<p class="exp-tag-consent__notice">This content is hosted by YouTube. When you load it, YouTube receives data about your visit.</p>
<button type="button" class="exp-tag-consent__load" hidden>Load from YouTube</button>
<a class="exp-tag-consent__link" href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s" rel="noopener noreferrer">Product tour (YouTube)</a>
</div><figcaption class="exp-tag-consent__caption"><p>A two-minute tour.</p></figcaption></figure>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="video_player"><p class="exp-tag-fallback__link"><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s">Product tour</a> (YouTube)</p><p>A two-minute tour.</p>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="video_player"><p class="exp-tag-fallback__link"><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ&amp;t=30s">Product tour</a> (YouTube)</p><p>A two-minute tour.</p>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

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

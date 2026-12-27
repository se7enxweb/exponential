# Folgen-Links (`social_follow`)

Links zu den Profilen der Organisation in sozialen Netzwerken.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `social_follow` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `person-plus` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `mastodon` | Mastodon-Profil | Adresse | nein |  | https |
| `bluesky` | Bluesky-Profil | Adresse | nein |  | https |
| `linkedin` | LinkedIn-Profil | Adresse | nein |  | https |
| `instagram` | Instagram-Profil | Adresse | nein |  | https |
| `youtube` | YouTube-Kanal | Adresse | nein |  | https |
| `facebook` | Facebook-Seite | Adresse | nein |  | https |
| `github` | GitHub-Profil | Adresse | nein |  | https |
| `pixelfed` | Pixelfed-Profil | Adresse | nein |  | https |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="social_follow" custom:title="Spring sale" custom:mastodon="https://mastodon.social/@example" custom:bluesky="https://bsky.app/profile/example.com"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_follow.tpl`, Wurzelelement `<nav class="exp-tag exp-tag-social-follow">` mit `data-exp-tag="social_follow"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<nav>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.

# Teilen-Links (`social_share`)

Links zum Teilen der Seite in sozialen Netzwerken und per E-Mail, ohne Tracker und ohne Skripte Dritter.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `social_share` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `share` |
| Skript | `customtags/exp-share.js` (braucht JavaScript) |
| Ausgaben | web, e-mail (Ersatzdarstellung), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `networks` | Netzwerke (durch ; getrennt) | Text | nein | `email;bluesky;linkedin;whatsapp` | `[a-z0-9_]+(;[a-z0-9_]+)*` |
| `url` | Linkadresse | Adresse | nein |  |  |
| `share_text` | Text zum Teilen | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="social_share" custom:url="https://www.example.com/offer"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_share.tpl`, Wurzelelement `<nav class="exp-tag exp-tag-social-share">` mit `data-exp-tag="social_share"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail und Druck: die gemeinsame Ersatzdarstellung `customtag/fallback.tpl` (Titel und Text).
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<nav>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.

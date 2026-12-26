# Chat-Link (`chat_link`)

Ein Link im Satz, der einen Chat bei WhatsApp, Signal, Telegram oder per SMS öffnet, ohne Tracking-Skript.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `chat_link` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `inline` |
| Symbol | `chat` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `service` | Nachrichtendienst | Auswahl | nein | `whatsapp` | `whatsapp`, `signal`, `sms`, `telegram` |
| `number` | Telefonnummer mit Ländervorwahl, nur Ziffern | Text | nein |  | `[0-9]{6,15}` |
| `handle` | Benutzername | Text | nein |  | `[A-Za-z0-9_]{3,40}` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="chat_link" custom:number="+4940123456">Text</custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/chat_link.tpl`, Wurzelelement `<span class="exp-tag exp-tag-chat-link">` mit `data-exp-tag="chat_link"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.

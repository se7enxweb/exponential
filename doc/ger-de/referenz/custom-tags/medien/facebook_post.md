# Facebook-Beitrag (`facebook_post`)

Ein öffentlicher Facebook-Beitrag, der erst nach Zustimmung lädt.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `facebook_post` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `chat-square-text` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `embed` |
| schema.org | `SocialMediaPosting` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `provider` | Dienst | Auswahl | nein | `facebook_post` | `facebook_post` |
| `url` | Beitragsadresse | Adresse (URL) | ja |  | nur https; Adresse des Dienstes |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="facebook_post" custom:provider="facebook_post" custom:url="https://www.facebook.com/examplepage/posts/pfbid0AbCdEf123" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von Facebook geladen. Der Platzhalter nennt den Dienst; erst wenn die Leserin oder der Leser „Von Facebook laden“ wählt, lädt der Rahmen. Der Link zum Inhalt funktioniert immer, auch ohne JavaScript. Der Rahmen kommt von `www.facebook.com`, das in `[CustomTagSettings] ConsentFrameHosts[]` stehen muss; ohne diesen Eintrag zeigt das Tag „Dieser Inhalt kann nicht angezeigt werden.“

Gültige Adressen sind die, die Sie auf der Website des Dienstes kopieren; die Prüfung beim Speichern lehnt andere ab.

## Barrierefreiheit

Der Platzhalter ist eine Abbildung, die den Anbieter im Text nennt; die Ladeschaltfläche ist eine echte Schaltfläche, der Link ein echter Link. Der geladene Rahmen erhält den Titel als zugänglichen Namen und den Fokus. Die Bildunterschrift (der Inhalt des Tags) bleibt unter dem Rahmen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/facebook_post.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/facebook_post.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

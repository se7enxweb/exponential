# ThingLink-Szene (`thinglink_scene`)

Ein interaktives ThingLink-Bild, -Video oder eine Tour, erst nach Zustimmung geladen.

[Alle Medien-Tags](index.md) · [Definition eines Custom Tags](../../custom-tag-definition.md)

| | |
| --- | --- |
| Tag-ID | `thinglink_scene` |
| Familie | media |
| Seit | 6.0.15 |
| Platzierung | Block |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Im Standardsatz | nein |
| Symbol im Editor | `puzzle` |
| JavaScript | ja, `exp-consent-facade.js`; ohne JavaScript bleibt der Inhalt lesbar |
| Ausgaben | web, E-Mail (eigene Vorlage) |
| Einwilligung | `embed` |
| schema.org | `CreativeWork` (JSON-LD) |
| Suchindex | `title` |

## Attribute

| Attribut | Beschriftung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `provider` | Dienst | Auswahl | nein | `thinglink` | `thinglink` |
| `url` | Seitenadresse | Adresse (URL) | ja |  | nur https; Adresse des Dienstes |
| `title` | Titel | Text | ja |  | höchstens 200 Zeichen |
| `poster` | Vorschaubild (E-Mail) | Bild (Knoten) | nein |  |  |

## Beispiel

Die gespeicherte Form (der Editor schreibt sie für Sie):

```xml
<paragraph><custom name="thinglink_scene" custom:provider="thinglink" custom:url="https://www.thinglink.com/scene/1234567890123456789" custom:title="Example"><paragraph>Text inside the tag.</paragraph></custom></paragraph>
```

## Datenschutz

Beim Laden der Seite wird nichts von ThingLink geladen. Der Platzhalter nennt den Dienst; erst wenn die Leserin oder der Leser „Von ThingLink laden“ wählt, lädt der Rahmen. Der Link zum Inhalt funktioniert immer, auch ohne JavaScript. Der Rahmen kommt von `www.thinglink.com`, das in `[CustomTagSettings] ConsentFrameHosts[]` stehen muss; ohne diesen Eintrag zeigt das Tag „Dieser Inhalt kann nicht angezeigt werden.“

Gültige Adressen sind die, die Sie auf der Website des Dienstes kopieren; die Prüfung beim Speichern lehnt andere ab.

## Barrierefreiheit

Der Platzhalter ist eine Abbildung, die den Anbieter im Text nennt; die Ladeschaltfläche ist eine echte Schaltfläche, der Link ein echter Link. Der geladene Rahmen erhält den Titel als zugänglichen Namen und den Fokus. Die Bildunterschrift (der Inhalt des Tags) bleibt unter dem Rahmen.

## Vorlagen

`design/standard/templates/content/datatype/view/ezxmltags/thinglink_scene.tpl`, `design/standard/templates/content/datatype/view/ezxmltags/email/thinglink_scene.tpl`. Ein Design überschreibt jede davon mit einer Datei gleichen Namens; Stile kommen aus `stylesheets/customtags/media.css` und den Design-Tokens (heller und dunkler Modus).

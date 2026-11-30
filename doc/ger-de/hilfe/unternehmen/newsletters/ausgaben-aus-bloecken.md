---
title: Newsletter-Ausgaben aus Blöcken
audience: businesses, editor, admin, sales-marketing
category: business-solutions
order: 52
summary: Wie Redakteure mit cjw_newsletter 5.2.0 eine Ausgabe aus den Blöcken eines Mail-Layouts im Layout-Editor von Exponential Layouts gestalten - was nötig ist, welche Blöcke eine Mail zeigen kann, was versendet und in der Vorschau gezeigt wird, die Mail-Prüfung, Sprachen, Kopien, das Lösen eines Layouts, die Skin-Einstellungen und warum Mail-Layouts nie auf Seiten erscheinen.
keywords: Layout-Ausgabe, mit Blöcken gestalten, Mail-Layout, Blöcke, Layout-Editor, Exponential Layouts, explayouts, explayouts_ui_api, Skin, Mail-Prüfung, Layout lösen, Vorschau, Testmail, Gmail-Kürzung, 102 KB, Dunkelmodus, ContentWidth, Artikel der Ausgabe, bedingte Blöcke, layout edition, compose with blocks, mail layout, mail check, detach layout
type: help
---
# Newsletter-Ausgaben aus Blöcken

Möchten Sie einen Newsletter mit einem großen Bild, zwei Spalten mit Artikeln und einer Schaltfläche, ohne dass ein
Designer die Vorlage des Skins ändert? Seit **cjw_newsletter 5.2.0** gestaltet ein Redakteur eine Ausgabe aus Blöcken
im Layout-Editor von Exponential Layouts. Diese Seite richtet sich an Redakteure, die Ausgaben bauen, und an den
Administrator, der die Funktion einrichtet.

## Inhalt

1. [Was Sie brauchen](#was-sie-brauchen)
2. [Klassische Ausgabe oder aus Blöcken gestaltet](#klassische-ausgabe-oder-aus-blöcken-gestaltet)
3. [Mit Blöcken gestalten](#mit-blöcken-gestalten)
4. [Die Blöcke, die eine Mail zeigen kann](#die-blöcke-die-eine-mail-zeigen-kann)
5. [Der Skin zeichnet den Rahmen](#der-skin-zeichnet-den-rahmen)
6. [Was versendet wird](#was-versendet-wird)
7. [Vorschau und Testmail](#vorschau-und-testmail)
8. [Die Mail-Prüfung](#die-mail-prüfung)
9. [Sprachen und Kopien](#sprachen-und-kopien)
10. [Layout lösen](#layout-lösen)
11. [Skin-Einstellungen](#skin-einstellungen)
12. [Mail-Layouts und die Seiten der Website](#mail-layouts-und-die-seiten-der-website)
13. [Checkliste Ausgaben aus Blöcken](#checkliste-ausgaben-aus-blöcken)

## Was Sie brauchen

- **cjw_newsletter 5.2.0** oder neuer, mit seinem Datenbank-Update von 5.1.0
  ([upgrade-5.2.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.2.0/doc/upgrade-5.2.md) des Pakets).
- **explayouts und explayouts_ui_api mit Mail-Layouts**, die Releases, die die Layout-Gruppe `mail` hinzufügen.

Ohne sie wird nichts von dieser Seite angeboten, und jede Ausgabe wird wie bisher vom Skin gestaltet.

## Klassische Ausgabe oder aus Blöcken gestaltet

Das Fenster einer Ausgabe zeigt eine Zeile **Layout**:

- **Vom Skin gestaltet**: eine klassische Ausgabe. Die Vorlage des Skins zeichnet sie, genau wie bisher.
- **Aus Blöcken gestaltet**: Die Ausgabe hat ein eigenes Mail-Layout. Die Zeile zeigt auch dessen Zustand:
  **veröffentlicht**, **unveröffentlichte Änderungen** oder **nie veröffentlicht**.

## Mit Blöcken gestalten

1. Öffnen Sie die Ausgabe und wählen Sie **Mit Blöcken gestalten**.
2. Die Website legt ein Mail-Layout für diese Ausgabe an und öffnet den Layout-Editor darauf.
3. Fügen Sie Blöcke hinzu, füllen Sie sie und wählen Sie **Veröffentlichen**. **Abbrechen**, **Veröffentlichen** und
   **Verwerfen** führen Sie zurück zur Ausgabe.

Eine Ausgabe hat höchstens ein Layout. Wählen Sie die Schaltfläche erneut, öffnet sich dasselbe Layout; danach bietet
die Ausgabe **Layout bearbeiten**, **Mail-Prüfung** und, bis sie versendet ist, **Layout lösen** an.

Wer darf das? Ein Redakteur braucht `newsletter/editorial`, das Recht, die Ausgabe zu bearbeiten, und die
Richtlinien, die der Layout-Editor verlangt, wie bei jedem Layout ([Der Layout-Editor](../../layout-editor.md)).

## Die Blöcke, die eine Mail zeigen kann

Ein Mail-Programm ist kein Browser: kein JavaScript, wenige Stile, Tabellen für das Layout und eine alte Engine in
Outlook für Windows. Deshalb bietet der Editor nur Blöcke an, die eine eigene **Mail-Darstellung** haben:

| Art | Blöcke |
|---|---|
| Text | Titel, Text, Rich Text, HTML-Schnipsel, Zitat |
| Bilder und Links | Bild, Schaltfläche oder Link, Karte |
| Aufbau | Abstand, Trennlinie, zwei Spalten |
| Inhalte | Liste, einzelner Inhalt |
| Newsletter | Artikel der Ausgabe (auch aus dem Artikel-Pool), Artikel zu Ihren Interessen, bedingte Blöcke |

- **Artikel der Ausgabe** zeigt die Artikel der Ausgabe in ihrer Reihenfolge, als Liste oder als Karten.
- **Artikel zu Ihren Interessen** wird beim Versand für jeden Abonnenten gefüllt.
- **Bedingte Blöcke** enthält Blöcke, die nur manche Abonnenten bekommen, mit denselben Bedingungen wie das Tag
  „Newsletter-Bedingung“.

Karussells, Slider, Reiter, Karten und Videos brauchen einen Browser und werden nicht angeboten. Zeigen Sie ein Video
oder eine Karte stattdessen als Bild mit Link. Jeder Block schreibt auch den Textteil der Mail.

## Der Skin zeichnet den Rahmen

Der Skin der Liste zeichnet weiterhin den Rahmen der Mail: den Kopf, den Fuß sowie die Links zum Abmelden und zu den
Einstellungen. Die Blöcke stehen darin. Alle vier Skins, die mit dem Paket kommen, können Blöcke einrahmen. Ein eigener
Skin kann es nur mit den beiden Layout-Vorlagen; das Versandformular einer Ausgabe aus Blöcken bietet nur solche Skins
an.

## Was versendet wird

- Ein Versand verwendet den **veröffentlichten** Stand des Layouts.
- Ein Layout, das **nie veröffentlicht** wurde, kann nicht versendet werden; das Versandformular sagt es.
- **Unveröffentlichte Änderungen** werden nicht versendet; das Versandformular weist darauf hin, dass der
  veröffentlichte Stand hinausgeht.
- Ein Versand behält seine Ausgabe. Eine spätere Änderung des Layouts ändert weder die Mails, die noch hinausgehen,
  noch das Archiv.

## Vorschau und Testmail

Die HTML- und Text-Vorschau der Ausgabe und die Testmail zeigen die Mail so, wie sie versendet wird: die Blöcke im
Rahmen des Skins und den Textteil. Den Skin wählen Sie wie bei einer klassischen Ausgabe. Senden Sie vor jedem echten
Versand eine Testmail an Ihre Testgruppe
([Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md#testen-bevor-jemand-anderes-sie-sieht)).

## Die Mail-Prüfung

**Mail-Prüfung** stellt die Mail im Skin und in der Hauptsprache der Liste dar und listet auf, was nicht in jedem
Mail-Programm funktionieren könnte, jede Warnung mit ihrem Block:

- ein Bild ohne Alternativtext;
- ein Bild, das über seine Adresse angegeben ist: Seine Größe ist unbekannt, und das Mail-Programm skaliert es;
- ein Block, der keine Mail-Darstellung mehr hat; er wird in der Mail weggelassen;
- freies HTML (HTML-Schnipsel, Rich Text), aus dem Skripte, Frames, Formulare oder Ähnliches entfernt wurden oder das
  Stile oder Klassen verwendet;
- eine Mail über 102 KB, die Gmail abschneidet (`[LayoutEditionSettings] ClippingLimit`);
- Blocktext auf einer Liste mit mehreren Sprachen (siehe unten).

Die Warnungen erscheinen auch im Versandformular. **Sie halten nie einen Versand auf.** Die Prüfung liest das HTML;
sie öffnet die Mail nicht in echten Mail-Programmen. Ein Test in echten Programmen bleibt ein Schritt von Hand.

## Sprachen und Kopien

- **Inhalte, die ein Block zeigt** (die Artikel der Ausgabe, ein Inhalt, die Einträge einer Liste), folgen der
  Sprache des jeweiligen Abonnenten, wie bei einer klassischen Ausgabe.
- **Text, der in einen Block getippt wird** (Titel, Text, Schaltfläche, Zitat, Karte), ist in jeder Sprache der Liste
  derselbe. Auf einer Liste mit mehreren Sprachen sagt die Mail-Prüfung das. Layouts pro Sprache gehören nicht zu
  diesem Release.
- Ein wiederkehrender Versand kopiert eine Vorlagen-Ausgabe. Ist die Vorlage aus Blöcken gestaltet, bekommt jede Kopie
  **ihre eigene Kopie** des veröffentlichten Layouts der Vorlage. Eine Änderung an der einen ändert nie die andere.

## Layout lösen

Anders entschieden? Bis zum ersten Versand macht **Layout lösen** die Ausgabe wieder zu einer klassischen Ausgabe. Das
Layout bleibt als ungenutztes Mail-Layout erhalten; ein Administrator kann es in der Layout-Liste entfernen. Nach einem
Versand behält die Ausgabe ihr Layout.

## Skin-Einstellungen

Die Blöcke schreiben ihre Stile aus den Einstellungen des Skins, `cjw_newsletter.ini [Skin_<name>]`:

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `ContentWidth` | `600` | Breite der Mail in Pixeln (320 bis 900); Bilder und Spalten richten sich danach |
| `FontFamily` | `Arial, Helvetica, sans-serif` | Die Schrift |
| `TextColor` | `#222222` | Textfarbe |
| `LinkColor` | die Akzentfarbe | Linkfarbe |
| `BackgroundColor` | `#ffffff` | Der Inhaltsbereich |
| `DarkMode` | `disabled` | `enabled`: Die Mail gibt helle und dunkle Farbschemata an |

Auf kleinen Bildschirmen stehen die beiden Spalten in Mail-Programmen, die das unterstützen, untereinander.
Mail-Programme mit Dunkelmodus färben eine Mail unter Umständen selbst um; prüfen Sie dort Bilder mit transparentem
Hintergrund.

## Mail-Layouts und die Seiten der Website

Layouts haben jetzt drei Gruppen: **site** (Seiten), **admin** (die Administration) und **mail**. Ein Mail-Layout wird
nie für eine Seite gezeichnet:

- Eine Layout-Regel, die ein Mail-Layout nennt, hat keine Wirkung. Die Regellisten markieren sie mit „Mail-Layout: wird
  auf keine Seite angewendet“.
- Die Layout-Listen der Website zeigen nie Mail-Layouts, und Layouts der Website bieten nie Blöcke an, die nur für
  Mails gedacht sind.

## Checkliste Ausgaben aus Blöcken

- [ ] cjw_newsletter 5.2.0 mit seinem Datenbank-Update; explayouts und explayouts_ui_api mit Mail-Layouts.
- [ ] Redakteure haben `newsletter/editorial` und die Richtlinien des Layout-Editors.
- [ ] Der Skin der Liste kann Blöcke einrahmen, und seine Einstellungen passen zu Ihrer Marke.
- [ ] Das Layout ist veröffentlicht, und die Ausgabe zeigt **veröffentlicht**.
- [ ] Die Mail-Prüfung zeigt keine Warnung, die Sie nicht gelesen haben.
- [ ] Eine Testmail sieht in den Mail-Programmen Ihrer Leser richtig aus.

## Verwandte Seiten

- [Newsletter für Unternehmen](README.md)
- [Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md)
- [Textprüfung und KI-Hilfe für Ausgaben](textpruefung-und-ki-hilfe-fuer-ausgaben.md)
- [Der Layout-Editor](../../layout-editor.md)
- [explayouts_ui_api](../../../funktionen/6.0/erweiterungen/explayouts_ui_api.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

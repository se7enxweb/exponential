---
title: Wie füge ich ein benutzerdefiniertes Tag wie einen Infokasten oder ein Zitat ein?
audience: editor
category: manual
order: 490
summary: Markieren Sie den Text oder setzen Sie den Cursor an die richtige Stelle, klicken Sie auf Custom tag, wählen Sie das Tag (factbox, quote, strike, sub, sup oder ein eigenes der Website) und füllen Sie seine Felder aus; die Templates der Website bestimmen, wie jedes Tag aussieht.
keywords: benutzerdefiniertes Tag, Infokasten, Faktenbox, Zitat, durchgestrichen, tiefgestellt, hochgestellt, Online-Editor, custom tag, factbox, fact box, quote, strike, subscript, superscript, insert custom tag, edit custom tag, remove custom tag, online editor, CustomTagSettings
type: help
---
# Wie füge ich ein benutzerdefiniertes Tag wie einen Infokasten oder ein Zitat ein?

Benutzerdefinierte Tags sind Bausteine, die eine Website dem Rich Text über Überschriften, Listen und Tabellen hinaus
hinzufügt. Eine neue Installation bietet **factbox** und **quote** (eigene Blöcke) sowie **strike**, **sub** und
**sup** (innerhalb einer Zeile); Ihre Website hat vielleicht mehr und hat womöglich einige ausgeblendet. Das Design der
Website bestimmt, wie jedes davon aussieht. Die Schaltflächennamen unten sind die des Editors TinyMCE 8.

## Wer das tun kann

Redakteure, die das Element bearbeiten dürfen.

## Schritte

1. Bearbeiten Sie das Element. Markieren Sie in einem Rich-Text-Feld den Text, den das Tag umschließen soll, oder
   setzen Sie den Cursor an die Stelle, an die es gehört.
2. Klicken Sie in der Werkzeugleiste auf **Custom tag**.
   Der Dialog **Insert custom tag** öffnet sich.
3. Wählen Sie das Tag unter **Tag**.
   Die Felder dieses Tags erscheinen (zum Beispiel ein Titel oder eine Ausrichtung) und ein Beispielbild, wo die
   Website eines hat. Ein Feld passt zu seinem Wert: ein Kontrollkästchen für Ja oder Nein, eine Liste zur Auswahl,
   eine Zahl mit ihrem Bereich.
4. Füllen Sie die Felder aus und klicken Sie auf **OK**.
   Das Tag erscheint im Text.
5. Um es später zu ändern, klicken Sie hinein und wählen Sie **Edit custom tag**; **Remove custom tag** nimmt es
   wieder heraus.
6. Klicken Sie auf **Zur Veröffentlichung schicken** und prüfen Sie das Ergebnis auf der Website mit **Vorschau**.

## Was schiefgehen kann

- **Der Dialog meldet, dass keine benutzerdefinierten Tags eingerichtet sind.** Ihre Website bietet keine an. Fragen
  Sie einen Administrator.
- **Das Tag, das Sie brauchen, ist nicht in der Liste.** Es ist auf dieser Website ausgeblendet oder existiert nicht.
  Benutzerdefinierte Tags richtet ein, wer die Website baut.
- **Das Tag sieht auf der Website schlicht aus.** Das Tag hat im Design der Website noch kein Template. Fragen Sie die
  Person, die sich um das Design kümmert.
- **Beim Speichern wird ein benutzerdefiniertes Tag gemeldet.** Ein Wert passt nicht zum Feld (eine Zahl außerhalb
  des Bereichs, eine nicht erlaubte Adresse, ein fehlender Pflichttitel), oder das Tag steht an einer Stelle, an der es
  nicht stehen darf (in einem anderen Tag, das es nicht erlaubt). Die Meldung nennt das Tag und das Feld. Korrigieren
  Sie es und speichern Sie erneut.
- **Ein Video zeigt einen Kasten mit einer Schaltfläche statt des Players.** Das ist gewollt: Der Player wird erst von
  YouTube oder Vimeo geladen, wenn der Leser es wählt. Der Link unter dem Kasten öffnet das Video auf der Website des
  Anbieters.
- **Ein Tag umschließt mehr oder weniger als gewollt.** Inline-Tags wie **sub** umschließen nur die markierten Wörter;
  Block-Tags wie **factbox** stehen als eigener Block. Entfernen Sie das Tag, markieren Sie neu und fügen Sie es
  erneut ein.

## Verwandte Seiten

- [Die Custom-Tag-Bibliothek](../../funktionen/6.0/custom-tag-bibliothek.md)
- [Tags für formatierten Text](../buch-lernen/rich-text-tags.md#eigene-tags)
- [Rich Text](../cms-entwickler/rich-text.md), für Website-Entwickler, die Tags hinzufügen
- [Templates für benutzerdefinierte Tags](../designer/vorlagen/templates-fuer-custom-tags.md)
- [Benutzerhandbuch](README.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

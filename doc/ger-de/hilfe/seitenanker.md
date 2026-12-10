---
title: Auf einen Abschnitt einer Seite verlinken
audience: editor, designer, user
category: publishing
order: 62
summary: Auf einer Website mit Seitenankern hat jede Überschrift und jeder Abschnitt eine eigene Adresse (seite#abschnitt): was Besucher sehen, wie man den Link eines Abschnitts kopiert, wie man aus Rich Text und von einer anderen Seite auf einen Abschnitt verlinkt und wie ein Link nicht bricht, wenn sich eine Überschrift ändert.
keywords: Seitenanker, Anker, Abschnittslink, Link auf eine Überschrift, Sprunglink, Fragment, Raute, #, Deep Link, Inhaltsverzeichnis, id, Link im Rich Text, PageAnchors, page anchors, anchor, section link, jump link, on this page
type: help
---
# Auf einen Abschnitt einer Seite verlinken

Auf einer Website, auf der **Seitenanker** eingeschaltet sind, hat jede Überschrift und jeder Abschnitt einer Seite
eine eigene Adresse: die Adresse der Seite, ein `#` und den Namen des Abschnitts.

```
https://example.com/ueber-uns#geschichte
```

Diese Adresse öffnet die Seite mit dem Abschnitt "Geschichte" direkt unter der Kopfzeile der Website, und der Abschnitt
leuchtet kurz auf, damit das Auge ihn findet. Diese Seite zeigt, wie Sie das als Redakteur nutzen. Ob Ihre Website es
hat, ist eine Einstellung der Website ([Seitenanker](../anleitungen/seitenanker.md) für die Personen, die sie
einrichten).

## Was Besucher sehen

- Bewegen Sie den Mauszeiger über eine Überschrift oder erreichen Sie sie mit der Tab-Taste: Ein kleines **`#`**
  erscheint dahinter. Auf Smartphones und Tablets ist das `#` immer da, etwas blasser.
- Ein Klick auf das `#` scrollt die Überschrift nach oben (direkt unter die Kopfzeile) und setzt die Adresse des
  Abschnitts in die Adressleiste, bereit zum Kopieren oder als Lesezeichen.
- Ein Link von anderswo auf einen Abschnitt öffnet die Seite bei diesem Abschnitt; der Abschnitt leuchtet einmal auf.
  Besucher, die in ihrem System weniger Bewegung eingestellt haben, bekommen einen Sprung ohne Animation und statt des
  Aufleuchtens einen schlichten Rahmen.
- Lange Seiten zeigen vor dem ersten Abschnitt vielleicht eine kurze Liste ihrer Abschnitte ("On this page"), wenn die
  Website sie nutzt.
- Auf Papier fallen die `#`-Zeichen und die Liste weg.

## Den Link eines Abschnitts kopieren

1. Öffnen Sie die Seite auf der Website (nicht in der Administration).
2. Zeigen Sie auf die Überschrift und klicken Sie ihr `#` an, oder klicken Sie mit der rechten Maustaste auf das `#`
   und wählen Sie "Link kopieren".
3. Die Adressleiste zeigt jetzt die Adresse mit `#...` am Ende. Kopieren Sie sie.

Der Teil nach dem `#` ist die **id** des Abschnitts. Sie wird aus dem Text der Überschrift gebildet: kleine
Buchstaben, Ziffern und Bindestriche, Umlaute ausgeschrieben (`Über uns` wird `ueber-uns`), `&` als `and`. Eine zweite
Überschrift mit demselben Text auf derselben Seite bekommt `-2` am Ende.

## Aus Rich Text auf einen Abschnitt verlinken

Legen Sie im Rich-Text-Editor wie gewohnt einen Link an und geben Sie ihm eine dieser Adressen:

| Link auf | Adresse |
|---|---|
| einen Abschnitt derselben Seite | `#geschichte` |
| einen Abschnitt einer anderen Seite der Website | den Link der Seite mit `#geschichte` dahinter, zum Beispiel `/ueber-uns#geschichte` |
| einen Abschnitt einer anderen Website | die vollständige Adresse, `https://example.com/ueber-uns#geschichte` |

Nehmen Sie den Teil nach dem `#` aus dem kopierten Link (oben), dann stimmt er genau. Ein Link auf einen Abschnitt,
den es nicht gibt, öffnet die Seite einfach oben.

## Damit ein Link nicht bricht

Eine aus dem Text einer Überschrift gebildete id **ändert sich, wenn sich der Text der Überschrift ändert**. Wenn Sie
"Geschichte" in "Unsere Geschichte" umbenennen, öffnet ein Link auf `#geschichte` stattdessen den Anfang der Seite.

- Für Links, die halten müssen (in einem Newsletter, auf einem gedruckten Flyer, von einer anderen Website), bitten
  Sie den Site-Gestalter, dem Abschnitt in seinem Template eine feste id zu geben, oder setzen Sie mit dem
  Anker-Werkzeug des Editors einen benannten Anker neben die Überschrift. Ids, die ein Template oder ein Redakteur
  gesetzt hat, ändert die Website nie.
- Nachdem Sie eine Überschrift umbenannt haben, auf die andere Seiten verlinken, passen Sie diese Links an.
- Geben Sie nicht selbst zwei Elementen einer Seite dieselbe id; die Website lässt Ihre so, wie sie sind.

## Wenn ein Link nicht dort landet, wo er soll

| Was Sie sehen | Was zu tun ist |
|---|---|
| die Seite öffnet sich oben | die id ist falsch oder die Überschrift wurde umbenannt: den Link neu kopieren |
| die Überschrift ist unter der Kopfzeile verdeckt | dem Site-Gestalter Bescheid geben, mit der Adresse und der Breite Ihres Fensters |
| neben Überschriften erscheint kein `#` | Seitenanker sind für diese Website nicht eingeschaltet, oder die Seite ist eine Druck- oder Gliederungsfassung |

## Verwandte Seiten

- [Seitenanker](../anleitungen/seitenanker.md): Einschalten und alle Einstellungen
- [Eine Seite drucken und ihre Gliederung](drucken-und-gliederungen.md)
- [Inhalte anlegen und bearbeiten](inhalte-bearbeiten.md)

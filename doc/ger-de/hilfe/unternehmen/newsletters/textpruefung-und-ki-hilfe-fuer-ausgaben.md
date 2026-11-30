---
title: Textprüfung und KI-Hilfe für Ausgaben
audience: businesses, editor, admin, sales-marketing
category: business-solutions
order: 55
summary: Was cjw_newsletter 5.1.0 dem Versandformular einer Ausgabe hinzufügt - eine Textprüfung mit Warnungen vor dem Versand, Vorschläge für Betreffzeilen und eine Prüfung des Textes durch den KI-Dienst der Website, die Aktion Newsletter tone im Bearbeitungsformular - wer sie nutzen darf, was an den KI-Dienst geht und was nicht, und wie ein Administrator sie einrichtet.
keywords: Textprüfung, KI-Hilfe, expai, Exponential Intelligence, Betreffzeilen vorschlagen, A/B-Test von Betreffzeilen, Text prüfen, Rechtschreibung, Tonfall, Spam, Newsletter-Ton, Tonleitfaden, BlockingChecks, CopyCheckSettings, AiAssistSettings, KI — prüfen, Nutzungsprotokoll, Datenschutz, Abmeldelink, Alternativtext, defekte Links, copy check, AI assist, subject proposals, AI review, newsletter tone
type: help
---
# Textprüfung und KI-Hilfe für Ausgaben

Ist der Abmeldelink enthalten? Ist der Betreff zu lang? Könnte der KI-Dienst einen besseren vorschlagen? Das
Versandformular einer Ausgabe beantwortet diese Fragen, bevor etwas hinausgeht. Diese Seite richtet sich an
Redakteure, die Ausgaben versenden, und an den Administrator, der die Funktion einrichtet. Sie brauchen
**cjw_newsletter 5.1.0** oder neuer. Die KI-Teile erfordern außerdem die Erweiterung
[expai](../../ki-agenten/expai/README.md) (Exponential Intelligence).

## Inhalt

1. [Was Sie im Versandformular sehen](#was-sie-im-versandformular-sehen)
2. [Die Textprüfung](#die-textprüfung)
3. [Warnungen, keine Sperre](#warnungen-keine-sperre)
4. [Vorschläge für Betreffzeilen](#vorschläge-für-betreffzeilen)
5. [Den Text prüfen lassen](#den-text-prüfen-lassen)
6. [Newsletter-Ton im Bearbeitungsformular](#newsletter-ton-im-bearbeitungsformular)
7. [Was an den KI-Dienst geht](#was-an-den-ki-dienst-geht)
8. [Wer die KI-Teile nutzen darf](#wer-die-ki-teile-nutzen-darf)
9. [Einstellungen für den Administrator](#einstellungen-für-den-administrator)
10. [Vor dem Versand](#vor-dem-versand)

## Was Sie im Versandformular sehen

Das Versandformular einer Ausgabe (`newsletter/send/<Knoten der Ausgabe>`) hat eine Karte **Textprüfung**:

- die **Textprüfung**: Warnungen zur Ausgabe, so wie sie versendet wird. Sie braucht keine KI und funktioniert auf
  jeder Website;
- **Betreffzeilen vorschlagen**: Vorschläge für den A/B-Test von Betreffzeilen, vom KI-Dienst der Website;
- **Text prüfen**: Hinweise zu Rechtschreibung, Grammatik, Tonfall, spamverdächtigen und unklaren Formulierungen, vom
  KI-Dienst.

Ohne expai oder mit ausgeschaltetem expai werden die KI-Schaltflächen nicht angezeigt, und nichts schlägt fehl. Die
Textprüfung läuft trotzdem.

## Die Textprüfung

Die Textprüfung betrachtet die Ausgabe, so wie sie versendet wird, in jedem Ausgabeformat der Liste (HTML und Text), in
der Hauptsprache der Liste. Jede Warnung nennt die Prüfung, das Ausgabeformat und die Stelle. Gibt es keine Warnung,
sagt das Formular, dass die Textprüfung nichts gefunden hat.

| Sie warnt, wenn | Einstellung (`[CopyCheckSettings]`) |
|---|---|
| Kein Abmeldelink in der Mail steht | |
| Ein Pflichttext fehlt, etwa Ihr Impressum | `RequiredText[]` |
| Der Betreff länger als empfohlen ist | `SubjectRecommendedLength=60` |
| Der Betreff überwiegend aus Großbuchstaben besteht | `CapitalsShare=0.6` |
| Der Betreff zu viele Ausrufezeichen hat | `MaxExclamationMarks=1` |
| Der Preheader fehlt, leer oder zu lang ist | `PreheaderClass=`, `PreheaderRecommendedLength=100` |
| Ein Bild kein `alt`-Attribut hat (`alt=""` für ein dekoratives Bild ist in Ordnung) | |
| Ein Link leer oder `#` ist | |
| Ein Link defekt ist, wie die Linkprüfung der Website zuletzt festgestellt hat | |
| Ein Link noch nicht geprüft wurde (ein Hinweis, keine Warnung) | |
| Die HTML-Mail fast nur aus Bildern mit wenig Text besteht | `MinTextCharacters=200` |
| Ein Textfeld noch die Markierung **KI — prüfen** trägt | |

„Defekt“ bedeutet, was der Cronjob der Linkprüfung bei seinem letzten Lauf festgestellt hat, mit der Zeit dieses
Laufs. Das Versandformular selbst stellt keine HTTP-Anfragen. Bedingte Teile einer Ausgabe werden alle zugleich
geprüft, die sichere Seite vor einem Versand.

## Warnungen, keine Sperre

Jede Warnung ist eine Warnung: Sie hält den Versand nicht auf. Ein Administrator kann Prüfungen nennen, deren
Warnungen einen Versand aufhalten, zum Beispiel den Abmeldelink:

```ini
[CopyCheckSettings]
BlockingChecks[]=unsubscribe_link
```

Das Versandformular lehnt den Versand dann ab und nennt den Befund. Die IDs der Prüfungen stehen in
[ai-assist.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.1.0/doc/ai-assist.md#copy-check) des Pakets.

> **Hinweis**
> Ein Testversand wird nie durch die Textprüfung aufgehalten, und die KI-Prüfung hält nie einen Versand auf.

## Vorschläge für Betreffzeilen

**Betreffzeilen vorschlagen** fragt den KI-Dienst nach Betreffzeilen, standardmäßig fünf. Jeder Vorschlag trägt die
Markierung **KI — prüfen**. Keiner wird von selbst verwendet.

- **Übernehmen** setzt einen Vorschlag in die erste leere Betreff-Variante (B, C ...) des A/B-Tests und schaltet den Test
  ein. Ein Betreff, den Sie eingetippt haben, wird nie ersetzt. Variante A, der eigene Betreff der Ausgabe, wird nie
  angetastet.
- Enthält jede Variante Text, ist **Übernehmen** nicht verfügbar. Leeren Sie zuerst eine Variante.
- Ein Vorschlag, den Sie unverändert verwenden, erscheint im A/B-Bericht als **KI-Vorschlag**. Ein bearbeiteter
  Vorschlag gilt als Ihr eigener.

Wie der A/B-Test den Gewinner wählt, ändert sich nicht
([Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md#ab-tests-von-betreffzeilen)).

## Den Text prüfen lassen

**Text prüfen** sendet den Text der Ausgabe in der gewählten Sprache und listet Hinweise auf: Rechtschreibung,
Grammatik, Tonfall, spamverdächtige und unklare Formulierungen. Jeder Hinweis zeigt die Stelle und einen Vorschlag.

In der Ausgabe wird nichts geändert und nichts gespeichert. Sie entscheiden, was Sie im Bearbeitungsformular
korrigieren.

## Newsletter-Ton im Bearbeitungsformular

Die Textfelder von Ausgaben und Artikeln bekommen im Bearbeitungsformular die expai-Aktion **Newsletter tone**. Wie
jede expai-Aktion füllt sie nur das Formular. Gespeichert wird erst, wenn Sie den Entwurf speichern.

Ein so geschriebener Text trägt die Markierung **KI — prüfen**, bis ein Mensch ihn bearbeitet oder als geprüft
markiert ([Entwürfe und menschliche Prüfung](../../ki-agenten/expai/entwuerfe-und-menschliche-pruefung.md)). Die
Textprüfung warnt vor solchen Feldern.

Die Website hat **einen Tonleitfaden**. Der Administrator legt ihn einmal fest, und die Vorschläge für Betreffzeilen
und die Prüfung des Textes verwenden denselben Text:

```ini
# settings/override/expai.ini.append.php
[FieldAction_preset_newsletter_tone]
Instruction=Persönlich, mit direkter Ansprache. Jede Tatsache, jeden Link und jeden Platzhalter unverändert lassen.
```

Der mitgelieferte Leitfaden ist neutral: freundlich, klar, direkt.

## Was an den KI-Dienst geht

Gesendet werden:

- der eigene Inhalt der Ausgabe, so wie er für den Versand aufbereitet wird, **bevor** Daten eines Abonnenten
  eingesetzt werden: der Betreff und die Textversion, mit Platzhaltern wie `[[first_name]]` oder `[[unsubscribe_url]]`
  so, wie sie sind;
- der Name der Liste, die Sprache und der Tonleitfaden der Website.

Nie gesendet werden: eine Adresse, ein Name oder ein anderes Feld eines Abonnenten, ein Abonnement, ein Interesse, ein
Segment, eine Statistik oder ein Listenmitglied.

Lange Ausgaben werden bei `[AiAssistSettings] MaxInputCharacters` abgeschnitten (standardmäßig 20000 Zeichen); die
Prüfung sagt dann, dass sie nur den Anfang abdeckt. Die Datenrichtlinie von expai entscheidet, ob die Ausgabe überhaupt
an den Anbieter des Modells gehen darf. Darf sie es nicht, sagt das Formular, dass der KI-Dienst für diese Ausgabe
nicht verwendet werden darf.

Jede Anfrage steht im Nutzungsprotokoll von expai als `newsletter:subjects` oder `newsletter:review`, mit der Ausgabe
([Das Dashboard und das Protokoll](../../ki-agenten/expai/dashboard-und-protokoll.md)).

## Wer die KI-Teile nutzen darf

Die KI-Schaltflächen erscheinen nur, wenn alles Folgende zutrifft:

1. expai ist installiert und aktiv.
2. Der Hauptschalter von expai ist für den Siteaccess eingeschaltet (`expai.ini [AISettings] Enabled=true`;
   standardmäßig aus) ([Der Hauptschalter und der Veto-Hook](../../ki-agenten/expai/hauptschalter-und-veto.md)).
3. `cjw_newsletter.ini [AiAssistSettings] Enabled=enabled` (der Standard).
4. Der Redakteur hat `newsletter/send`, `expai/write` und die Berechtigung für das Modell
   ([Berechtigungen für KI-Funktionen](../../ki-agenten/expai/berechtigungen-fuer-ki-funktionen.md)).

## Einstellungen für den Administrator

Legen Sie sie in `settings/override/cjw_newsletter.ini.append.php` fest:

```ini
[AiAssistSettings]
# disabled: die KI-Teile nie anbieten, auch wo expai eingeschaltet ist
Enabled=enabled
# ein Modell-Alias von expai; leer: das Modell, das expai für den Redakteur verwendet
ExpaiModel=
# Anzahl der Vorschläge für Betreffzeilen pro Anfrage (1 bis 20)
ProposalCount=5
MaxInputCharacters=20000

[CopyCheckSettings]
# disabled: keine Textprüfung
Enabled=enabled
RequiredText[]=Beispiel GmbH, Beispielstraße 1
BlockingChecks[]
```

`Enabled=enabled` verlässt sich auf den eigenen Schalter von expai, der standardmäßig aus ist. Soll der Newsletter
zusätzlich eigens zustimmen, setzen Sie `[AiAssistSettings] Enabled=disabled` und schalten Sie ihn nur dort ein, wo Sie
ihn wollen.

Wiederkehrende Versände, die ein Zeitplan auslöst, durchlaufen das Versandformular nicht und werden nicht geprüft.

## Vor dem Versand

- [ ] Die Textprüfung zeigt keine Warnung, die Sie nicht gelesen haben.
- [ ] Der Abmeldelink und Ihre Pflichttexte stehen in der Mail.
- [ ] Jeder übernommene Vorschlag und jeder KI-Text wurde von einem Menschen gelesen; kein Feld zeigt noch
      **KI — prüfen**.
- [ ] Ein Testversand an Ihre Testgruppe sieht richtig aus ([Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md#testen-bevor-jemand-anderes-sie-sieht)).

## Verwandte Seiten

- [Newsletter für Unternehmen](README.md)
- [Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md)
- [Exponential Intelligence (expai)](../../ki-agenten/expai/README.md)
- [Berechtigungen für KI-Funktionen](../../ki-agenten/expai/berechtigungen-fuer-ki-funktionen.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

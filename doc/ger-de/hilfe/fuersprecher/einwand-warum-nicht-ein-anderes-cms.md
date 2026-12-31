---
title: "Einwand: „Warum nicht ein anderes CMS?“"
audience: advocate
category: advocacy
order: 34
summary: Wie ein Fürsprecher „Warum nicht ein bekannteres CMS?“ fair beantwortet - prüfbare Eigenschaften vergleichen, nie das andere Produkt beschreiben, nach dem Bedarf fragen, sagen, wo Exponential nicht passt - mit Fragen und Antwortvorlagen.
keywords: Einwand, Vergleich, anderes CMS, Alternativen, Wettbewerber, warum Exponential, fairer Vergleich, Bedarf, Eignung, passt nicht, Respekt, objection, comparison, other CMS, alternatives, competitors, why Exponential, fair comparison, needs, fit, not the right fit, respect
type: help
---
# Einwand: „Warum nicht ein anderes CMS?“

Diese Seite ist für Fürsprecher, die gefragt werden: „Warum nicht einfach ein bekannteres CMS?“ Die faire Antwort ist
nie „weil das andere schlecht ist“. Sie lautet: „Das kann Exponential, so prüfen Sie es, und hier passt es nicht.“ Die
Regeln stammen aus [Exponential sachlich vergleichen](../geschaeft/exponential-sachlich-vergleichen.md#die-regeln-eines-fairen-vergleichs).

## Inhalt

1. [Die Regeln](#die-regeln)
2. [Zuerst nach dem Bedarf fragen](#zuerst-nach-dem-bedarf-fragen)
3. [Wo Exponential gut passt](#wo-exponential-gut-passt)
4. [Wo es nicht passt](#wo-es-nicht-passt)
5. [Antwortvorlagen](#antwortvorlagen)
6. [Sagen Sie nicht](#sagen-sie-nicht)

## Die Regeln

1. **Vergleichen Sie Eigenschaften, nicht Ruf.** Eine Lizenzdatei, eine Release-Geschichte, eine Liste von Datenbanken.
2. **Jede Aussage hat eine Quelle.**
3. **Beschreiben Sie nie ein anderes Produkt.** Was ein anderes Produkt kann, findet die Person in dessen eigener
   Dokumentation.
4. **Datieren Sie Ihre Zahlen.**
5. **Nennen Sie die Grenzen von sich aus.**

## Zuerst nach dem Bedarf fragen

Die beste Antwort beginnt mit Fragen:

1. „Welche Inhalte verwalten Sie, und haben sie eine Struktur (Produkte, Veranstaltungen, Personen), oder sind es
   überwiegend Seiten?“
2. „Wie viele Websites und Sprachen?“
3. „Wer bearbeitet, und braucht man Freigaben und Versionen?“
4. „Welche Fähigkeiten und welches Hosting haben Sie?“
5. „Wie lange muss die Website leben?“

Ordnen Sie die Antworten dann den dokumentierten Stärken von Exponential zu oder sagen Sie ehrlich, dass es nicht am
besten passt.

## Wo Exponential gut passt

| Bedarf | Eigenschaft von Exponential | Quelle |
|---|---|---|
| Strukturierte Inhalte vieler Typen | Ein vollständig anpassbares Inhaltsmodell, in der Administration definiert | [Das Inhaltsmodell und das Bearbeiten von Inhalten](../../anleitungen/inhaltsmodell-und-bearbeitung.md) |
| Mehrere Websites und viele Sprachen aus einer Installation | Siteaccesses, Übersetzungen pro Inhalt, von rechts nach links | [Funktions-Highlights](../geschaeft/funktionshighlights-fuer-kunden.md#mehrere-sites-aus-einer-installation) |
| Redaktionelle Kontrolle | Entwürfe, Versionen, Freigabe-Workflows, ein Prüfprotokoll | [Funktions-Highlights](../geschaeft/funktionshighlights-fuer-kunden.md#strukturierte-inhalte-freigabe-und-versionen) |
| Ein Shop im selben System | Der eingebaute Shop | [Shop-Dashboard](../../funktionen/6.0/shop-dashboard.md) |
| Freie Wahl beim Hosting | Sechs Datenbanken, Betriebssysteme in Stufen | [Gesprächspunkte: Hosting](gespraechspunkte-hosting-datenbanken-freiheit.md) |
| Langes Leben und keine Bindung an einen Anbieter | GPL-Code mit öffentlicher Geschichte seit 2002 | [Gesprächspunkte: Langlebigkeit](gespraechspunkte-langlebigkeit-und-geschichte.md) |

## Wo es nicht passt

Sagen Sie das selbst. Jeder Punkt ist dokumentiert in
[Wo Exponential nicht passt](../geschaeft/exponential-sachlich-vergleichen.md#wo-exponential-nicht-die-richtige-wahl-ist):

- Microsoft SQL Server ist auf einem Release vor 6.0.15 vorgeschrieben (ab 6.0.15 wird er unterstützt).
- Ein reines Symfony-Projekt ohne den Legacy-Kernel: Dann ist Exponential Platform DXP das passende Familienmitglied.
- Shared Hosting, das lang laufende Prozesse verbietet: Velocity kann dort meist nicht laufen.
- Mehr als 62 Inhaltssprachen in einer Installation auf einem Release: Es gibt sie auf dem Hauptzweig, standardmäßig aus
  ([Abschnitt 13 von Inhaltssprachen](../../anleitungen/inhaltssprachen.md#13-mehr-als-62-sprachen)).
- Eine vollständig übersetzte Administration in einer Sprache, die heute nicht vollständig ist.
- Ein veröffentlichtes SLA-Dokument: Das Projekt veröffentlicht keines; Verträge kommen von Anbietern.

## Antwortvorlagen

```text
NEUTRAL
Depends what you need. Exponential is strongest when content has structure (many content types),
when you run several sites or languages from one install, and when editors need versions and approvals.
If you mostly need a simple blog, other tools may suit you better. What are you building?

AFTER THEY DESCRIBE THEIR NEEDS
For <their need>, Exponential has <property> (<link>). You can try it in a few minutes on SQLite:
<link to Install in one command>. Compare it with the other options on the same checklist.

WHEN IT IS NOT A FIT
Honestly, for <their need> Exponential isn't the best fit: <documented limit> (<link>). Good luck with
the project - and if your needs change, the forums are open.
```

Ein Vergleichsraster zum gemeinsamen Ausfüllen steht in
[Exponential sachlich vergleichen](../geschaeft/exponential-sachlich-vergleichen.md#ein-vergleichsraster-zum-ausfüllen).

## Sagen Sie nicht

- Irgendetwas Negatives über ein anderes Produkt, sein Unternehmen oder seine Benutzer.
- „Exponential kann alles, was X kann.“
- „X ist unsicher / langsam / am Aussterben.“
- Zahlen zur Beliebtheit irgendeines Produkts.

## Verwandte Seiten

- [Andere Projekte und Unternehmen respektieren](andere-projekte-respektieren.md)
- [Exponential sachlich vergleichen](../geschaeft/exponential-sachlich-vergleichen.md)
- [Einwände als Fürsprecher beantworten](einwaende-beantworten.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

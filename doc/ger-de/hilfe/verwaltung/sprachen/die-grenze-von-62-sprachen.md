---
title: Die Grenze von 62 Sprachen
audience: government, admin, project-manager
category: public-sector
order: 290
summary: Eine Exponential-Installation hat unter 64-Bit-PHP 62 Plätze für Inhaltssprachen (unter 32-Bit-PHP 30), und auf dem Hauptzweig weitere Sprachen, wenn das eingeschaltet ist. Warum, was zählt und was nicht, wie Sie einen Platz frei machen, wie Sie mehr Sprachen bekommen und was das für öffentliche Stellen mit vielen Sprachen oder vielen Websites in einer Installation bedeutet.
keywords: Sprachgrenze, 62 Sprachen, mehr als 62 Sprachen, exp:language:extra, maxCount, Sprachmaske, 64-Bit-PHP, Inhaltssprachen, viele Sprachen, Multisite, Kapazitätsplanung, language limit, 62 languages, language mask, 64-bit PHP, content languages, many languages, multisite, capacity planning
type: help
---
# Die Grenze von 62 Sprachen

Diese Seite richtet sich an Administratoren und Projektleitungen, die eine Installation mit vielen Sprachen planen,
zum Beispiel ein nationales Portal oder viele Websites, die sich eine Installation teilen. Die Fakten stammen aus
[Sprachen in Exponential, Abschnitt 11](../../../sprachen.md#11-die-grenze-von-62-inhaltssprachen).

![Der Zähler der Inhaltssprachen: wie viele genutzt werden und wie viele noch hinzugefügt werden können](../../bilder/government/gov-languages-limit.webp)

## Inhalt

1. [Die Grenze](#die-grenze)
2. [Was zählt](#was-zählt)
3. [Einen Platz frei machen](#einen-platz-frei-machen)
4. [Mehr als 62 Sprachen](#mehr-als-62-sprachen)
5. [Planung](#planung)

## Die Grenze

**Exponential 6.0.15 (Hauptzweig main): keine feste Höchstzahl an Inhaltssprachen.** 62 davon können Hauptsprache von
Inhalten sein; jede weitere ist eine Sprache für Übersetzungen. Die weiteren werden einmal eingeschaltet:
`./console exp:language:extra`.

**Exponential 6.0.14 und älter:** höchstens 62 Inhaltssprachen (30 unter 32-Bit-PHP).

**Exponential Platform:** mehr als 62 Inhaltssprachen ab Core 6.0.0.9, 5.1.7 und 4.6.33.10. 62 davon können Hauptsprache
von Inhalten sein; die weiteren sind für Übersetzungen. Auf Linie 5 gilt das nur für Exponential Platform Legacy 5.
Ältere Versionen und alle anderen Linien: höchstens 62.

| Produkt und Version | Inhaltssprachen insgesamt | Davon als Hauptsprache möglich | Einschalten |
|---|---|---|---|
| Exponential 6.0.15 (Hauptzweig main) | **Keine feste Höchstzahl** | 62 | Die ersten 62: nichts zu tun. Jede weitere: einmal `./console exp:language:extra` |
| Exponential 6.0.14 und älter | Höchstens 62 (30 unter 32-Bit-PHP) | Alle | Nichts zu tun |
| Exponential Platform mit Core 6, ab 6.0.0.9 | **Keine feste Höchstzahl** | 62 | Die ersten 62: nichts zu tun. Jede weitere: einmal, im Exponential auf derselben Datenbank ([Abschnitt 13](../../../anleitungen/inhaltssprachen.md#13-mehr-als-62-sprachen)) |
| Exponential Platform mit Core 4.6, ab 4.6.33.10 | **Mehr als 62** | 62 | Ebenso |
| Exponential Platform Legacy 5, Core ab 5.1.7 | **Mehr als 62** | 62 | Ebenso, in seinem eigenen Exponential |
| Exponential Platform: ältere Versionen, Nexus 1.3 und alle anderen Linien | Höchstens 62 | Alle | Nichts zu tun. Keine weiteren in einer gemeinsamen Datenbank einschalten |

62 Sprachen haben einen Platz (30 unter 32-Bit-PHP; `eZContentLanguage::maxCount()`). Jede
von ihnen ist ein Bit einer Ganzzahl, der Sprachmaske, die Objekte, Versionen und Klassen tragen; Bit 0 ist die
Markierung „Immer verfügbar“, und das Vorzeichenbit wird nicht verwendet. **Setup > Sprachen** zeigt, wie viele
Sprachen genutzt werden und wie viele noch hinzugefügt werden können; das Formular zum Hinzufügen verweigert eine
Sprache jenseits der Grenze und sagt, wie Sie einen Platz frei machen.

Die 62 Plätze bleiben, wie sie sind, denn eigener Code, Extensions und Berichte lesen die Maske. Der Hauptzweig von
Exponential kann daneben weitere Sprachen haben, wenn das eingeschaltet ist: siehe
[Mehr als 62 Sprachen](#mehr-als-62-sprachen).

## Was zählt

| Zählt | Zählt nicht |
|---|---|
| unter Setup > Sprachen hinzugefügte Inhaltssprachen | die Locale-Dateien in `share/locale/` (368 werden mitgeliefert) |
| eine Sprache, die hinzugefügt und nie genutzt wurde | Oberflächenübersetzungen |
| die Testsprache Lorem Ipsum, solange sie hinzugefügt ist | eine Locale, die nur als `Locale` eines Siteaccess für die Formate gewählt ist |

## Einen Platz frei machen

Entfernen Sie eine Inhaltssprache, in der kein Objekt und keine Klasse eine Übersetzung hat (siehe „Eine Übersetzung
sicher entfernen“); ihr Bit wird frei, und die nächste hinzugefügte Sprache erhält das niedrigste freie Bit. Entfernen
Sie die Testsprache, wenn Ihr Test abgeschlossen ist.

## Mehr als 62 Sprachen

Auf dem Hauptzweig (main) kann eine Installation mehr als 62 Inhaltssprachen haben. Das ist **standardmäßig aus**, und
bei einer Website mit bis zu 62 Sprachen ändert sich nichts. Ist es eingeschaltet, nimmt eine weitere Sprache einen
freien Platz, wenn es einen gibt, und ist sonst eine Sprache *ohne Platz*.

| Eine Sprache ohne Platz | |
|---|---|
| Inhalte | werden in sie übersetzt und nie in ihr angelegt |
| Hauptsprache | nie: Die Hauptsprache eines Objekts, einer Klasse, eines Objektzustands oder eines Tags hat einen der 62 Plätze |
| Immer verfügbar | nie, denn das ist die Hauptsprache |
| Wenn später ein Platz frei wird | bleibt sie eine Sprache ohne Platz |
| Alles andere | ist gleich: Siteaccesses, der Editor, Versionen, Adressen, auf Sprachen begrenzte Rechte, Workflow-Ereignisse, Pakete |

Geben Sie die 62 Plätze also den Sprachen, in denen Ihre Inhalte geschrieben werden.

`./console exp:language:extra` zeigt den Zustand und was gegen das Einschalten spricht; derselbe Schalter ist unter
**Setup > Sprachen**. Erstellen Sie zuerst eine Sicherung. Das Einschalten braucht zwei Schritte im Abstand von
mindestens 6 Minuten, und Sie bestätigen dabei, dass keine andere Software auf derselben Datenbank Übersetzungen
verlieren kann. Ein älteres Exponential würde sie verlieren: Schalten Sie nicht ein, solange eines die Datenbank
benutzt.

**Mit Exponential Platform auf derselben Datenbank.** Die Platform speichert in diesen Sprachen ab Core 6.0.0.9, 4.6.33.10
und, in Platform Legacy 5, 5.1.7. Einige Versionen davor verweigern das Speichern, noch ältere verlieren die
Übersetzungen. Abschnitt 13 der Anleitung nennt sie; schalten Sie nicht ein, solange eine Platform die Datenbank benutzt,
die dort nicht steht.

Jeder Schritt, die Kosten und was Sie nie tun dürfen: [Abschnitt 13 von
Inhaltssprachen](../../../anleitungen/inhaltssprachen.md#13-mehr-als-62-sprachen).

## Planung

| Situation | Überlegung |
|---|---|
| Ein Land mit wenigen Amtssprachen | weit unter der Grenze |
| Viele Websites in einer Installation, jede mit eigenen Sprachen | zählen Sie die Vereinigung aller Sprachen; regionale Varianten (`fre-FR`, `fre-CA`, `fre-BE`) belegen jeweils ein Bit |
| Ein Portal, das in sehr vielen Sprachen veröffentlicht | prüfen Sie, ob regionale Varianten nötig sind; dann mehr als 62 Sprachen (Hauptzweig) oder getrennte Installationen |

Bevorzugen Sie eine Inhaltssprache pro Sprache, sofern sich eine Variante nicht wirklich inhaltlich unterscheidet; die
Formate eines Landes können ohne eigene Inhaltssprache aus der `Locale` des Siteaccess kommen.

## Verwandte Seiten

- [Sprachen in Exponential](../../../sprachen.md#11-die-grenze-von-62-inhaltssprachen)
- [Inhaltssprachen](../../../anleitungen/inhaltssprachen.md)
- [Eine Inhaltssprache hinzufügen](eine-inhaltssprache-hinzufuegen.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

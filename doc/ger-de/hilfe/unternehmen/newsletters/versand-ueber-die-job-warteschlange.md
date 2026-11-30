---
title: Newsletter-Versand über die Job-Warteschlange
audience: businesses, admin, hosting
category: business-solutions
order: 75
summary: Wie cjw_newsletter 5.0.0 Ausgaben über die Job-Warteschlange von Exponential versendet, statt auf den Cron zu warten - Einschalten, was sich für Redakteure ändert, warum jede Mail höchstens einmal hinausgeht, was „Ergebnis unbekannt“ bedeutet und wie ein Administrator solche Einträge erneut versendet oder schließt.
keywords: Warteschlangen-Versand, Job-Warteschlange, expqueue, Worker, Newsletter-Versand, höchstens einmal, Ergebnis unbekannt, erneut versenden, schließen, ClaimTimeout, Paket, Cron, Dead Letter, Bestätigungsmail, queue delivery, job queue, unknown outcome, send again, close
type: help
---
# Newsletter-Versand über die Job-Warteschlange

Startet Ihr Newsletter erst, wenn der Cron läuft, und fürchten Sie, dass ein Absturz manche Mails doppelt versendet?
Der Warteschlangen-Versand löst beides. Diese Seite richtet sich an den Administrator oder Hosting-Partner, der ihn
einschaltet, und an Führungskräfte, die wissen müssen, was sich ändert. Sie brauchen **cjw_newsletter 5.0.0** oder
neuer.

## Inhalt

1. [Was der Warteschlangen-Versand tut](#was-der-warteschlangen-versand-tut)
2. [Einschalten](#einschalten)
3. [Ist er wirksam](#ist-er-wirksam)
4. [Was sich für Redakteure ändert](#was-sich-für-redakteure-ändert)
5. [Höchstens einmal, und Ergebnis unbekannt](#höchstens-einmal-und-ergebnis-unbekannt)
6. [Erneut versenden oder schließen](#erneut-versenden-oder-schließen)
7. [Die Cron-Teile weiterlaufen lassen](#die-cron-teile-weiterlaufen-lassen)
8. [Mails zum Abonnement](#mails-zum-abonnement)
9. [Ausschalten und auf ein älteres Release wechseln](#ausschalten-und-auf-ein-älteres-release-wechseln)
10. [Checkliste Warteschlangen-Versand](#checkliste-warteschlangen-versand)

## Was der Warteschlangen-Versand tut

Ohne Warteschlangen-Versand versenden zwei Cron-Teile einen Newsletter: Der eine baut die Warteschlange eines
Versands auf, der andere versendet sie. Beide warten auf das Intervall des Cron
([Zustellung der Newsletter-Mails](zustellung-der-newsletter-mails.md#die-cron-teile)).

Mit dem Warteschlangen-Versand übergibt der Newsletter diese Arbeit an die Job-Warteschlange von Exponential, die
Erweiterung [expqueue](../../../funktionen/6.0/erweiterungen/expqueue.md):

- Ein Job baut die Warteschlange eines Versands auf, sobald es etwas aufzubauen gibt.
- Jeder Versand bekommt einen Zustell-Job. Er versendet ein Paket, gibt den Worker frei und kommt wieder, wenn das
  nächste Paket gehen darf.
- Jeder Empfänger wird in der Datenbank beansprucht, bevor die Mail hinausgeht. So wird jede Mail **höchstens
  einmal** versendet.

Der Warteschlangen-Versand ist **standardmäßig aus**. Ausgeschaltet oder ohne expqueue funktioniert alles wie bisher.

## Einschalten

Der Administrator erledigt das einmal, auf der Website, die Newsletter versendet:

1. Aktivieren Sie die Erweiterung `expqueue` in den Siteaccesses, die Newsletter versenden: in der Administration und
   im Siteaccess des Cron.
2. Installieren Sie ihre Tabellen: `./console ext:expqueue:install-schema`.
3. Lassen Sie einen Worker laufen: den Cron-Teil `expqueue` jede Minute
   (`php runcronjobs.php -q -s <siteaccess> expqueue`) oder den systemd-Dienst von expqueue. Worker laufen nie
   innerhalb einer Web-Anfrage.
4. Schalten Sie die Funktion in `settings/override/cjw_newsletter.ini.append.php` ein:

   ```ini
   [QueueDeliverySettings]
   QueueDelivery=enabled
   ```

5. Leeren Sie den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`) und laden Sie PHP-FPM neu.

Die vollständige Referenz mit Job-Typen, Klassen und Parallelität ist
[queue-delivery.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.0.0/doc/queue-delivery.md) des Pakets.

## Ist er wirksam

Der Warteschlangen-Versand ist nur wirksam, wenn alle drei Bedingungen erfüllt sind:

- `QueueDelivery=enabled`;
- `expqueue` ist im aktuellen Siteaccess aktiv;
- die Tabellen von expqueue sind vorhanden.

Das Newsletter-Dashboard (**Newsletter** im oberen Menü) hat einen Block **Warteschlangen-Versand**. Er sagt, ob die
Funktion wirksam ist. Ist sie eingeschaltet, aber nicht wirksam, sagt er, warum, zum Beispiel weil expqueue nicht
aktiv ist oder die Tabellen fehlen.

## Was sich für Redakteure ändert

Redakteure schreiben, testen und versenden Ausgaben wie bisher
([Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md)). Was ihnen auffällt:

- Ein Versand beginnt innerhalb der nächsten Runden des Workers, nicht erst beim nächsten Cron-Lauf.
- Ein geplanter Versand beginnt zu seiner Zeit.
- Der erste Schritt einer Willkommensserie geht etwa eine Minute nach der Freigabe des Abonnements hinaus.
- Jeder Versand geht Paket für Paket hinaus (`[ThrottleSettings] BatchSize`), innerhalb der Ratenbegrenzungen aus
  [Zustellung der Newsletter-Mails](zustellung-der-newsletter-mails.md#ratenbegrenzungen-und-pakete). Pro Transport
  läuft immer nur ein Paket, zwei Versände über denselben Transport wechseln sich also ab.
- Bounces, Wiederholungen abgelehnter Mails und Ablehnungen durch die E-Mail-Einstellungen funktionieren genau wie
  bisher.

## Höchstens einmal, und Ergebnis unbekannt

Bevor eine Mail hinausgeht, wird ihr Empfänger für das Paket, das sie versendet, als **wird versendet** markiert. Das
Ergebnis wird geschrieben, nachdem der Mailserver geantwortet hat.

Was geschieht, wenn ein Worker mitten in einem Paket abbricht? Die Mails dieses Pakets sind vielleicht hinausgegangen,
vielleicht nicht. Nach 15 Minuten (`[QueueDeliverySettings] ClaimTimeout`, 900 Sekunden) erhalten diese Empfänger den
Status **Ergebnis unbekannt**.

> **Hinweis**
> Einträge mit unbekanntem Ergebnis werden **nie von selbst erneut versendet**. Eine möglicherweise verlorene Mail ist
> besser als ein mögliches Duplikat. Ein Mensch entscheidet.

Ein Eintrag mit unbekanntem Ergebnis gilt als erledigt, sodass der Versand trotzdem abgeschlossen werden kann.

## Erneut versenden oder schließen

Ein Administrator entscheidet, was mit Einträgen mit unbekanntem Ergebnis geschieht:

- In der Administration: Öffnen Sie die **Statistik** der Ausgabe und ihren Teil **Versand**. **Erneut versenden**
  macht die Einträge sofort fällig, ein abgeschlossener Versand wird wieder geöffnet. **Schließen** markiert sie als
  abgebrochen. Beides erfordert die Richtlinie `newsletter/send`.
- Auf der Konsole:

  ```bash
  ./console ext:cjw_newsletter:queue --unknown                                  # die Versände mit unbekannten Einträgen
  ./console ext:cjw_newsletter:queue --resolve-unknown=<send id> --action=resend
  ./console ext:cjw_newsletter:queue --resolve-unknown=<send id> --action=close
  ```

Was sollten Sie wählen? Versenden Sie erneut, wenn eine fehlende Mail schwerer wiegt als ein Duplikat, zum Beispiel
bei einer Mitteilung, die jeder Leser bekommen muss. Schließen Sie, wenn ein Duplikat die Leser mehr stören würde als
eine Lücke, zum Beispiel bei einem regelmäßigen Newsletter.

Ist das Audit-Protokoll eingeschaltet, wird jede Entscheidung mit dem Versand, der Anzahl und der Aktion festgehalten,
nie mit einer Adresse.

## Die Cron-Teile weiterlaufen lassen

Lassen Sie die Cron-Teile `cjw_newsletter` und `cjw_newsletter_mailbox` in der Crontab. Mit dem Warteschlangen-Versand
sind sie das Sicherheitsnetz:

- Der Teil, der Warteschlangen aufbaut, läuft wie bisher, und jeder Versand, den er aufbaut, bekommt seinen Zustell-Job.
- Der Teil, der die Warteschlange abarbeitet, versendet keine Newsletter-Mail mehr. Er setzt veraltete Einträge auf
  „Ergebnis unbekannt“ und reiht einen Zustell-Job erneut ein, wenn ein Worker einen verloren hat.
- Ein Zustell-Job, der endgültig gescheitert ist (ein **toter** Job), bleibt einem Administrator überlassen. Wiederholen
  Sie ihn in der Job-Warteschlange der Administration (`expqueue/job/<id>`) oder mit `./console ext:expqueue:retry`.
  Die Statistik des Versands sagt, wenn das der Fall ist.

Lehnt die Warteschlange Arbeit ab (ein Kontingent, eine belegte Sperre), stört das nie das Versandformular. Die
Ablehnung wird protokolliert, und der Cron übernimmt die Arbeit bei seinem nächsten Lauf.

## Mails zum Abonnement

Bestätigungs- und Informationsmails werden weiterhin sofort versendet, während der Anfrage des Besuchers, damit er eine
Sekunde später „Sehen Sie in Ihr Postfach“ liest. Scheitert das aus einem **vorübergehenden** Grund (der Mailserver ist
nicht erreichbar oder antwortet „später versuchen“), versendet jetzt ein Job die Mail erneut. Ein dauerhafter Fehler
führt wie bisher zu einem Bounce der Adresse.

## Ausschalten und auf ein älteres Release wechseln

Setzen Sie `QueueDelivery=disabled` und leeren Sie den INI-Cache. Offene Versände laufen beim nächsten Lauf mit dem
Cron weiter.

Bevor Sie das Paket auf ein Release vor 5.0.0 zurücksetzen:

1. Erledigen Sie jeden Eintrag mit unbekanntem Ergebnis (**Erneut versenden** oder **Schließen**, oder
   `--resolve-unknown`).
2. Warten Sie, bis kein Eintrag mehr **wird versendet** ist.

Ältere Releases kennen diese beiden Status nicht.

## Checkliste Warteschlangen-Versand

- [ ] cjw_newsletter 5.0.0 oder neuer ist installiert.
- [ ] `expqueue` ist in der Administration und im Siteaccess des Cron aktiv, seine Tabellen sind installiert.
- [ ] Ein Worker läuft jede Minute, als Cron-Teil oder systemd-Dienst.
- [ ] `QueueDelivery=enabled` ist gesetzt, der INI-Cache geleert, PHP-FPM neu geladen.
- [ ] Der Dashboard-Block **Warteschlangen-Versand** meldet, dass er wirksam ist.
- [ ] Die Cron-Teile des Newsletters laufen weiter.
- [ ] Nach jedem großen Versand prüft jemand im Dashboard, ob es unbekannte Einträge oder tote Jobs gibt.

## Verwandte Seiten

- [Newsletter für Unternehmen](README.md)
- [Zustellung der Newsletter-Mails](zustellung-der-newsletter-mails.md)
- [Ausgaben schreiben und versenden](ausgaben-schreiben-und-versenden.md)
- [expqueue](../../../funktionen/6.0/erweiterungen/expqueue.md)
- [Cronjobs](../../../anleitungen/cronjobs.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

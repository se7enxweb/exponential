---
title: Such-Backends
audience: hosting, admin
category: hosting
order: 190
summary: Die Suchoptionen, die ein Hoster für Exponential-Websites anbieten kann - die eingebaute Datenbanksuche mit ihren Grenzen und der verzögerten Indizierung, der Neuaufbau des Index, die optionale Solr-Suche über die Erweiterung exp_find, der Befehl exp:solr und settings/solr.ini, und was der Betrieb jeweils kostet.
keywords: Suche, Such-Backend, eZSearchEngine, eingebaute Suche, DelayedIndexing, indexcontent, ezpending_actions, updatesearchindex, Solr, exp_find, eZ Find, ezfind, solr.ini, exp:solr, SolrSettings, Enabled, Url, BinaryPath, LogSearchStats, personenbezogene Daten, Hosting, Zusatzoption, search, search backend, built-in search, personal data, hosting, add-on
type: help
---
# Such-Backends

Diese Seite ist für Produktmanager und Systemadministratoren bei einem Hosting-Anbieter, die entscheiden, ob
Exponential-Websites nur die eingebaute Suche oder einen optionalen Solr-Suchserver bekommen, und die das eine oder das
andere betreiben. Sie beantwortet: wie die eingebaute Suche funktioniert und was sie braucht, wann indiziert wird, wie
Sie den Index neu aufbauen und was Solr über die Erweiterung exp_find umfasst. Quellen:
[Kapitel 10.8](../../../installation/10-nach-der-installation.md#108-suchindex-und-bildverarbeitung),
`settings/site.ini [SearchSettings]`, `settings/solr.ini` und
[Befehle zur Serversteuerung](../../../funktionen/6.0/befehle-fuer-webserver-und-solr.md).

## Inhalt

1. [Die zwei Optionen](#die-zwei-optionen)
2. [Die eingebaute Suche](#die-eingebaute-suche)
3. [Verzögerte Indizierung und Cron](#verzögerte-indizierung-und-cron)
4. [Den Index neu aufbauen](#den-index-neu-aufbauen)
5. [Solr über exp_find](#solr-über-exp_find)
6. [Der Befehl exp:solr](#der-befehl-expsolr)
7. [Suche in einem Tarif anbieten](#suche-in-einem-tarif-anbieten)
8. [Checkliste](#checkliste)
9. [Verwandte Seiten](#verwandte-seiten)

## Die zwei Optionen

| | Eingebaute Suche | Solr über exp_find |
|---|---|---|
| Engine | `eZSearchEngine` (`site.ini [SearchSettings] SearchEngine`) | die Erweiterung `ezfind` mit einem Solr-Server |
| Der Index liegt in | der Datenbank der Website | dem Solr-Server |
| Zusätzlich zu betreibender Dienst | keiner | ein Solr-Server, lokal oder entfernt |
| Standardmäßig installiert | ja | ja, inaktiv: `se7enxweb/exp_find` in `extension/ezfind`, pro Website eingeschaltet |
| Auf MongoDB | führen Sie die Cronjobs nach der Installation einmal aus, um den Index aufzubauen | in diesem Repository nicht angegeben |

## Die eingebaute Suche

Die eingebaute Engine hält ihren Index in der Datenbank und braucht daher nichts über die Website selbst hinaus. Ihre
Grenzen, aus `settings/site.ini [SearchSettings]`:

| Schlüssel | Mitgeliefert | Bedeutung |
|---|---|---|
| `MaximumSearchLimit` | `30` | die meisten Treffer, die eine Anfrage verlangen darf |
| `MaximumSearchTextWords`, `MaximumSearchTextLength` | `16`, `1024` | längere Suchtexte werden abgeschnitten |
| `AllowEmptySearch` | `disabled` | leere Suchen kosten viele Ressourcen |
| `EnableWildcard` | `false` | die Suche mit Platzhaltern kann die Leistung stark beeinträchtigen |
| `LogSearchStats` | `disabled` | die Statistik speichert jede Phrase, die ein Besucher eingegeben hat, was personenbezogene Daten enthalten kann |

> **Hinweis**
> Lassen Sie `LogSearchStats` aus, es sei denn, ein Kunde braucht die Statistik und hat die personenbezogenen Daten
> bedacht, die sie enthält. Dies ist keine Rechtsberatung; Kunden müssen selbst klären, was sie speichern dürfen.

## Verzögerte Indizierung und Cron

Inhalte werden beim Veröffentlichen indiziert, es sei denn, `[SearchSettings] DelayedIndexing` ist `enabled` (oder
`classbased` mit `DelayedIndexingClassList[]`): Dann stellt das Veröffentlichen das Objekt nur in die Tabelle
`ezpending_actions`, und `indexcontent.php` aus dem Standard-Cron-Teil indiziert es später. Das Veröffentlichen großer
Objekte geht so schneller.

Für einen Hoster bedeutet das: **Eine Website mit verzögerter Indizierung hängt von Cron ab.** Ohne die Cronjobs
erscheinen neue Inhalte nie in der Suche. Stellen Sie sicher, dass der Standard-Cron-Teil für jede solche Website läuft
([Cronjobs](../betrieb/cronjobs.md)).

## Den Index neu aufbauen

Nach einem Import, einem Datenbankumzug oder wenn Suchergebnisse falsch sind:

```bash
php bin/php/updatesearchindex.php --clean --allow-root-user      # --clean removes the old index first
```

Führen Sie es als Benutzer der Website aus, und auf einer großen Website in einer ruhigen Stunde. Mit exp_find indizieren
Sie mit den eigenen Werkzeugen der Erweiterung neu ([Kapitel 14](../../../installation/14-migration-von-4x.md)).

## Solr über exp_find

exp_find (bis Release 3.0.20 eZ Find genannt) ist die Solr-Suchmaschine für Exponential, mit viel mehr Funktionen als
die eingebaute Suche. Es ist neu in Exponential 6.0.15: Jede Standardinstallation hat es, und es ist nicht
standardmäßig aktiviert. Die `composer.json` verlangt `se7enxweb/exp_find`, das `extension/ezfind` installiert
([exp_find](https://github.com/se7enxweb/exp_find)). Ein älteres
Projekt, das es noch nicht hat, fügt es so hinzu:

```bash
composer require se7enxweb/exp_find:^3.0.22
php bin/php/ezpgenerateautoloads.php -e
```

dann `ActiveExtensions[]=ezfind` in `settings/override/site.ini.append.php`, leeren Sie den INI-Cache und starten Sie
Velocity neu, wenn er die Website ausliefert ([Kapitel 3.5](../../../installation/03-den-code-beschaffen.md#35-extensions-sind-composer-pakete)).
exp_find 3.0.21 läuft mit PHP 7.4 und 8.0 bis 8.6 und liefert Apache Solr 4.10.1 mit, das unter Java 8 läuft; ein
eigener Solr-4.x-Server funktioniert mit der Konfiguration aus `extension/ezfind/java/solr/ezp-default/conf`. Release
3.0.21 ergänzt das Schema um die eztags-Felder `ezf_df_tags` und `ezf_df_tag_ids`: Kopieren Sie `schema.xml` in Ihren
Solr-Core, starten Sie Solr neu und indizieren Sie neu. Ein Projekt, das noch `se7enxweb/ezfind` nennt, wechselt mit
`composer remove se7enxweb/ezfind && composer require se7enxweb/exp_find:^3.0.22`
([exp_find](../../../funktionen/6.0/erweiterungen/exp_find.md)).

`settings/solr.ini` sagt der Installation, wo Solr ist. Solr ist aus, bis es eingeschaltet wird:

```ini
# settings/override/solr.ini.append.php
[SolrSettings]
Enabled=true
# a running Solr, local or remote, base URL with scheme and port
Url=http://127.0.0.1:8983
# or, for a Solr installed on this machine and managed by exp:solr:
#BinaryPath=/opt/solr/bin/solr
#Host=127.0.0.1
#Port=8983
#DataDir=
```

| Schlüssel | Mitgeliefert | Bedeutung |
|---|---|---|
| `Enabled` | `false` | Hauptschalter |
| `Url` | leer | ein laufendes Solr; wenn gesetzt, gilt Solr als anderswo verwaltet |
| `BinaryPath` | leer | die Steuerbinärdatei von Solr einer lokalen Instanz (genutzt, wenn `Url` leer ist) |
| `Host`, `Port` | `127.0.0.1`, `8983` | wo ein lokales Solr lauscht |
| `DataDir` | leer | der eigene Standard von Solr gilt |
| `RunDir`, `LogDir` | `var/vc/solr/run`, `var/vc/solr/log` | PID- und Logdateien |
| `StartTimeout` | `60` | Sekunden, die `start` auf eine Antwort von Solr wartet |

## Der Befehl exp:solr

```bash
php bin/php/console exp:solr status --allow-root-user
php bin/php/console exp:solr ping --allow-root-user
php bin/php/console exp:solr start --allow-root-user      # local instance only
```

| Verb | Was es tut |
|---|---|
| `status` | ob Solr konfiguriert ist und, falls ja, ob es antwortet |
| `start`, `stop`, `restart` | führen das eigene Starten und Stoppen von Solr für eine lokale Instanz aus (`BinaryPath`); mit einer entfernten `Url` melden sie, dass es anderswo verwaltet wird |
| `ping` | Solr fragen, ob es läuft |

Solange Solr nicht konfiguriert ist, sagt jedes Verb das, und `start` endet mit einem Wert ungleich null, sodass eine
Überwachungsprüfung „nicht konfiguriert“ nie für „läuft“ hält ([Befehle zur Serversteuerung](../../../funktionen/6.0/befehle-fuer-webserver-und-solr.md#expsolr-ein-optionaler-suchserver)).

## Suche in einem Tarif anbieten

Optionen, aus denen ein Hoster wählen kann:

- **Nur die eingebaute Suche.** Nichts zusätzlich zu betreiben; passt zu den meisten Websites.
- **Solr als Zusatzoption**, auf einem Solr-Server, den der Hoster für mehrere Kunden betreibt (`Url` gesetzt), oder auf
  dem dedizierten Server des Kunden (`BinaryPath`). Planen Sie seinen Speicher und seine Festplatte getrennt von PHP, und
  sichern Sie seinen Index oder können Sie ihn neu aufbauen.
- **Vom Kunden bereitgestelltes Solr.** `Url` zeigt darauf; `exp:solr status` und `ping` prüfen es, Starten und Stoppen
  sind Sache des Kunden.

> **Tipp**
> Was immer Sie anbieten: Nehmen Sie `exp:solr status` für Websites mit Solr in die Überwachung auf, und eine Prüfung,
> dass die Cronjobs laufen, für Websites mit verzögerter Indizierung.

## Checkliste

- [ ] Jede Website kennt ihre Engine: `SearchEngine` und, für exp_find, `[SolrSettings] Enabled`.
- [ ] Cron führt den Standard-Teil aus, wo `DelayedIndexing` an ist.
- [ ] `LogSearchStats` aus, es sei denn, ein Kunde hat darum gebeten.
- [ ] Speicher, Festplatte und Backups von Solr geplant, wenn es angeboten wird.
- [ ] `exp:solr status` in der Überwachung für Solr-Websites.

## Verwandte Seiten

- [Kapitel 10.8: Suchindizierung und Bildverarbeitung](../../../installation/10-nach-der-installation.md#108-suchindex-und-bildverarbeitung)
- [Suchen](../../suchen.md) (für Redakteure)
- [Cronjobs](../betrieb/cronjobs.md) und [Zustandsprüfungen und Verfügbarkeit](../betrieb/zustandspruefungen-und-verfuegbarkeit.md)
- [Befehle zur Serversteuerung](../../../funktionen/6.0/befehle-fuer-webserver-und-solr.md)
- [Composer und Git auf Servern](composer-und-git-auf-servern.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

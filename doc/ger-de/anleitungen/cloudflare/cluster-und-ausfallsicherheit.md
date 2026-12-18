---
title: Cloudflare Load Balancing, Failover und Ausfallsicherheit für Exponential-Cluster
audience: admin, hosting
summary: Eine Exponential-Website mit Cloudflare Load Balancing auf mehrere Knoten verteilen - Pools, Monitore auf den Zustandsrouten der Inhalts-API, Sitzungen geteilt oder mit Session Affinity gebunden, was die Knoten teilen müssen (DFS-Speicher, der Zustand des HTTP-Caches, Leerungen), Wartung Knoten für Knoten, Argo Smart Routing, Always Online und stale-if-error, Failover auf einen Standby und DNS für die ausgehende Mail der Website (SPF, DKIM, DMARC) mit Cloudflare.
keywords: Cloudflare, Load Balancing, Load Balancer, Pool, Ursprung, Monitor, Zustandsprüfung, /api/content/v1/health/ready, health.ready, EnabledSetList, health, Session Affinity, __cflb, ezpSessionHandlerDB, Sitzungen, DFS-Cluster, SharedStateDir, Failover, Standby, Steering, Argo Smart Routing, Always Online, stale-if-error, ClientStaleIfError, Wartungsmodus, 503, Retry-After, MX, SPF, DKIM, DMARC, MailSettings, TransportServer, Email Routing, Cluster, health check, sessions, maintenance mode
type: guide
---
# Cluster und Ausfallsicherheit

[Cloudflare-Anleitung](README.md) · Zurück: [Headless und Edge](headless-und-edge.md) · Weiter: [Betrieb und Checkliste](betrieb-und-checkliste.md)

## Inhalt

1. [Bevor Sie verteilen: was die Knoten teilen](#bevor-sie-verteilen-was-die-knoten-teilen)
2. [Pools und Ursprünge](#pools-und-ursprünge)
3. [Zustandsprüfungen](#zustandsprüfungen)
4. [Sitzungen und Affinität](#sitzungen-und-affinität)
5. [Wartung Knoten für Knoten](#wartung-knoten-für-knoten)
6. [Failover auf einen Standby](#failover-auf-einen-standby)
7. [Argo Smart Routing](#argo-smart-routing)
8. [Always Online und Wartung](#always-online-und-wartung)
9. [Mail-DNS für die Website](#mail-dns-für-die-website)

## Bevor Sie verteilen: was die Knoten teilen

Cloudflare Load Balancing sendet jede Anfrage an einen von mehreren Ursprüngen. Exponential muss so eingerichtet sein,
dass jeder Knoten jede Anfrage beantworten kann ([Clustering-Überblick](../../funktionen/6.0/clustering-ueberblick.md),
[Clustering und gemeinsamer Speicher (Hosting)](../../hilfe/hosting/betrieb/clustering-und-gemeinsamer-speicher.md)):

| Was | Wie geteilt |
|---|---|
| Die Datenbank | eine Datenbank (oder ein Primärserver mit Replikaten) für alle Knoten |
| Gespeicherte Dateien (`var/<site>/storage/`) | der DFS-Cluster: eine NFS-Freigabe oder ein Bucket ([R2](speicher-und-medien.md#r2-als-s3-dfs-backend)) |
| Sitzungen | ein gemeinsamer Speicher oder Session Affinity am Load Balancer ([unten](#sitzungen-und-affinität)) |
| Der rollenbewusste HTTP-Cache | jeder Knoten hält seine eigenen Seiten; Leerungen erreichen jeden Knoten über `httpcache.ini SharedStateDir` auf dem gemeinsamen Speicher |
| Leerungen an Cloudflare | gesendet von dem Knoten, auf dem veröffentlicht wurde; Cloudflare ist ein Cache für alle |
| Cron-Teile | auf einem Knoten, sofern ein Teil nicht für jeden Knoten gedacht ist |

## Pools und Ursprünge

- Ein **Pool** pro Rechenzentrum oder Anbieter, ein **Ursprung** pro Exponential-Knoten (seine öffentliche Adresse oder
  sein [Tunnel](sicherheit.md#cloudflare-tunnel-statt-offener-ports)).
- Ursprünge behalten ihr eigenes TLS-Zertifikat für den Hostnamen der Website; mit Full (strict) muss jeder ein gültiges
  vorlegen ([SSL/TLS](dns-proxy-und-tls.md#ssltls-full-strict)).
- Jeder Knoten braucht dieselben `TrustedProxies[]` für die Adressbereiche von Cloudflare, und die Firewall jedes Knotens
  lässt nur diese zu.
- Gewichte pro Ursprung lassen einen größeren Knoten mehr Verkehr übernehmen; Steering nach Latenz oder Region passt zu
  Pools an mehreren Orten.

## Zustandsprüfungen

Ein Monitor sollte fehlschlagen, wenn ein Knoten keine echten Seiten ausliefern kann, und weder Sitzungen anlegen noch
Caches füllen.

| Monitor-Pfad | Was er beweist | Hinweise |
|---|---|---|
| `/api/content/v1/health/ready` | PHP, die Datenbank, `var`, der Cache und der Speicher antworten; `503`, wenn eines ausfällt | braucht das Feature-Set `health` (`rest.ini [ApiOperationSettings] EnabledSetList[]=health`) und die eingeschaltete Inhalts-API ([Zustand und Status](../../headless/zustand-und-status.md)) |
| `/api/content/v1/health/live` | PHP antwortet | nur eine Liveness-Probe |
| Eine kleine öffentliche Seite | der ganze Stack rendert | schwerer; stellen Sie sicher, dass sie keine Sitzung startet |

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

- Monitor-Einstellungen: Methode `GET`, erwarteter Code `200`, der Hostname der Website im Header `Host`, Intervall 60
  Sekunden, zwei Wiederholungen.
- Anonyme Antworten von `live` und `ready` dürfen `[ContentApiSettings] AnonymousMaxAge` Sekunden gecacht werden; die
  Monitore des Load Balancers gehen direkt zum Ursprung und werden von der Zone nicht gecacht, aber ein Cache am Ursprung
  (der Response-Cache von Velocity) könnte antworten. Senken Sie `AnonymousMaxAge`, wenn jede Probe PHP erreichen muss.
- Lassen Sie die Monitore durch den [Request Shield](../request-shield.md) und durch Ihre WAF-Regeln; Cloudflare
  dokumentiert die Adressbereiche, aus denen seine Zustandsprüfungen kommen.
- [Zustandsprüfungen und Verfügbarkeit (Hosting)](../../hilfe/hosting/betrieb/zustandspruefungen-und-verfuegbarkeit.md)
  vergleicht die Möglichkeiten.

## Sitzungen und Affinität

Standardmäßig (`site.ini [Session] Handler=` leer) hält PHP die Sitzungen, meist in Dateien auf jedem Knoten. Ein
angemeldeter Benutzer, der an einen anderen Knoten gesendet wird, ist dann abgemeldet. Entweder:

- **teilen Sie die Sitzungen**: `Handler=ezpSessionHandlerDB` (Sitzungen in der Datenbank) oder der Redis- oder
  Valkey-Sitzungshandler von PHP, der für alle Knoten auf einen Server zeigt; oder
- **binden Sie Benutzer an einen Knoten**: Session Affinity "By cookie" am Load Balancer (Cloudflare setzt dazu sein
  eigenes Cookie `__cflb`). Einfach, aber ein ausfallender Knoten nimmt die Sitzungen seiner Benutzer mit.

Geteilte Sitzungen sind für Redakteure die bessere Wahl: Die Administration hält Entwürfe und Sperren ohnehin in der
Datenbank.

## Wartung Knoten für Knoten

Der Wartungsmodus von Exponential ([Wartungsmodus](../wartungsmodus.md)) beantwortet Seiten und die API mit
`503 Service Unavailable`, `Retry-After` und `no-store`, sodass der Monitor diesen Knoten aus dem Pool nimmt. Für ein
Upgrade:

1. Deaktivieren Sie den Ursprung im Pool (oder lassen Sie das den Wartungsmodus über den Monitor erledigen).
2. Aktualisieren Sie den Knoten und prüfen Sie ihn über seine eigene Adresse.
3. Aktivieren Sie ihn wieder, dann den nächsten Knoten.

Datenbankmigrationen, auf die der Code jedes Knotens angewiesen ist, laufen einmal, beim Umschalten, wie die
Upgrade-Anleitung es sagt ([Aktualisieren](../aktualisieren.md)).

## Failover auf einen Standby

- **Steering "Off" mit Failover**: aller Verkehr an den primären Pool, der Standby-Pool nur, wenn jeder Ursprung des
  primären Pools ausgefallen ist.
- Der Standby muss aktuell sein: ein Datenbank-Replikat, das hochgestuft werden kann, und derselbe Speicher (ein Bucket,
  den beide nutzen, oder eine synchronisierte Kopie). Ein Standby auf einem schreibgeschützten Replikat kann Besucher
  bedienen; Redakteure dürfen dort erst veröffentlichen, wenn es hochgestuft ist.
- Ein Fallback-Pool kann eine statische Kopie der Website sein (ein Ziel des
  [statischen Veröffentlichens](../statisches-veroeffentlichen.md), von Pages ausgeliefert), sodass Besucher den zuletzt
  veröffentlichten Stand lesen, während der Cluster ausgefallen ist.

## Argo Smart Routing

Argo leitet den Verkehr zwischen Edge und Ursprung über die schnelleren Wege von Cloudflare. Das hilft ungecachten
Anfragen (angemeldete Benutzer, die Administration, die API, die Suche), wenn der Ursprung weit von den Besuchern
entfernt ist. In Exponential ändert sich nichts; abgerechnet wird nach Verkehr.

## Always Online und Wartung

- **Zuerst veraltete Inhalte:** Mit `httpcache.ini ClientStaleIfError=<n>` erlaubt der Kernel dem Edge, eine
  abgelaufene Seite `<n>` Sekunden lang auszuliefern, während der Ursprung ausfällt
  ([Seiten am Edge cachen](seiten-am-edge-cachen.md#veraltete-inhalte-während-der-ursprung-arbeitet-oder-ausfällt)).
  Das deckt anonyme Seiten ab, die Cloudflare bereits hält.
- **Always Online** liefert eine gespeicherte Kopie öffentlicher Seiten aus, wenn der Ursprung gar nicht erreichbar ist.
  Es deckt nur gespeicherte anonyme Seiten ab; angemeldete Benutzer, Formulare und die API erhalten einen Fehler.
  Behandeln Sie es als letzten Ausweg, nicht als Plan.
- **Eigene Fehlerseiten** bei Cloudflare (für `5xx`- und `1xxx`-Fehler) können Ihr Design statt dem von Cloudflare
  zeigen.

## Mail-DNS für die Website

Exponential sendet Mail selbst (`site.ini [MailSettings]`: standardmäßig `Transport=sendmail`, oder `SMTP` mit
`TransportServer`, `TransportPort`, `TransportConnectionType`). Cloudflare sendet sie nicht; das DNS von Cloudflare hält
nur die Einträge, die sie vertrauenswürdig machen:

- **`MX`** und die `A`-Einträge des Mailservers: nur DNS, nie über den Proxy.
- **SPF** (`TXT` auf der sendenden Domain): Nennen Sie den Server oder Relay, der wirklich sendet, zum Beispiel
  `v=spf1 include:<your relay's SPF> -all`.
- **DKIM**: der `TXT`-Eintrag, in dem Ihr Relay oder Mailserver den Schlüssel veröffentlicht.
- **DMARC**: `_dmarc` `TXT`, beginnen Sie mit `p=none` und einer Berichtsadresse und verschärfen Sie später.
- Direkt vom Webserver zu senden, schreibt die Adresse des Ursprungs in die Header der Mail. Senden Sie hinter Cloudflare
  über einen SMTP-Relay (`Transport=SMTP`), damit der Ursprung verborgen bleibt.
- **Email Routing** bei Cloudflare leitet eingehende Mail für die Domain an andere Postfächer weiter; die Mail der
  Website sendet es nicht.

## Verwandte Seiten

- [HAProxy vor Exponential](../haproxy/README.md): derselbe Cluster hinter einem eigenen Load Balancer
- [Clustering-Überblick](../../funktionen/6.0/clustering-ueberblick.md)
- [Clustering und gemeinsamer Speicher (Hosting)](../../hilfe/hosting/betrieb/clustering-und-gemeinsamer-speicher.md)
- [Zustandsprüfungen und Verfügbarkeit (Hosting)](../../hilfe/hosting/betrieb/zustandspruefungen-und-verfuegbarkeit.md)
- [Mehrere Varnish-Server und Cluster](../varnish/mehrere-server-und-cluster.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

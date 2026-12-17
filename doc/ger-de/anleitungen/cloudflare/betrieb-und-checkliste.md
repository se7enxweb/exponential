---
title: Exponential hinter Cloudflare betreiben - API-Tokens, Logs, Analysen und eine Checkliste
audience: admin, hosting
summary: Der tägliche Betrieb einer Exponential-Website hinter Cloudflare - API-Tokens mit geringsten Rechten für Leeren, Workers und DNS und wo sie liegen, ablesen, was der Edge getan hat (cf-cache-status, cf-ray, X-Exp-Cache, Analysen, Logpush in einen Bucket oder einen Log-Dienst), eine Anfrage in beiden Logs finden, Änderungen, die Sorgfalt brauchen (die Adressbereiche von Cloudflare, Regeln, Deployments), Zeitgrenzen und eine Checkliste für das Go-Live.
keywords: Cloudflare, API-Token, geringste Rechte, Cache Purge, Zone Read, DNS Edit, Workers Scripts, R2-Token, TokenFile, Geheimnisspeicher, Worker-Geheimnisse, Analysen, Web Analytics, Logpush, Logs, cf-ray, CF-Ray, cf-cache-status, X-Exp-Cache, exp_proxy_purge.log, Log des Request Shields, 524, 520, 521, 522, Adressbereiche, Checkliste, Go-Live, API token, least privilege, analytics, checklist
type: guide
---
# Betrieb und Checkliste

[Cloudflare-Anleitung](README.md) · Zurück: [Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md)

## Inhalt

1. [API-Tokens](#api-tokens)
2. [Was der Edge getan hat: Header](#was-der-edge-getan-hat-header)
3. [Analysen und Logs](#analysen-und-logs)
4. [Fehler von Cloudflare](#fehler-von-cloudflare)
5. [Änderungen, die Sorgfalt brauchen](#änderungen-die-sorgfalt-brauchen)
6. [Checkliste](#checkliste)

## API-Tokens

Ein Token pro Aufgabe, jedes mit dem Wenigsten, das es braucht, beschränkt auf die Zone (oder den Bucket), mit der es
arbeitet:

| Aufgabe | Berechtigungen | Aufbewahrt in |
|---|---|---|
| Leeren beim Veröffentlichen (`exp_proxy_purge`) | Zone > Cache Purge > Purge | einer `0600`-Datei, die `TokenFile` nennt |
| Leeren aus einem Worker oder Webhook-Empfänger | Zone > Cache Purge > Purge | einem Worker-Geheimnis (`wrangler secret put`) |
| Workers und Pages aus der CI bereitstellen | Account > Workers Scripts > Edit, Account > Cloudflare Pages > Edit | dem Geheimnisspeicher der CI |
| R2 für das S3-DFS-Backend | ein R2-Token mit Object Read & Write auf einem Bucket | Umgebungsvariablen, die der Geheimnisspeicher des Kernels liest |
| Analysen oder DNS für das Monitoring lesen | Zone > Analytics > Read, Zone > DNS > Read | dem Monitoring-System |
| DNS-Einträge ändern | Zone > DNS > Edit | dem Konto einer Person, nicht einem Server |

- Verwenden Sie nie den Global API Key. Legen Sie ein Token nie in eine INI-Datei, ein Template, ein Repository, den
  Code eines Frontends, ein Ticket oder einen Chat.
- Beschränken Sie Tokens, wo möglich, auf die Quelladressen, die sie verwenden (Client IP Filtering), und geben Sie
  ihnen ein Ablaufdatum, das Sie bewusst verlängern.
- `./console ext:exp_proxy_purge:test` zeigt, ob das Purge-Token funktioniert; das Log `var/log/exp_proxy_purge.log`
  enthält es nie.

## Was der Edge getan hat: Header

| Header | Von | Sagt Ihnen |
|---|---|---|
| `cf-cache-status` | Cloudflare | `HIT`, `MISS`, `EXPIRED`, `REVALIDATED`, `STALE`, `UPDATING`, `BYPASS`, `DYNAMIC` (nicht cachebar) |
| `age` | Cloudflare | Sekunden, die die Kopie schon am Edge liegt |
| `cf-ray` | Cloudflare | die ID der Anfrage, auch in den Logs von Cloudflare und auf seinen Fehlerseiten |
| `X-Exp-Cache` | der HTTP-Cache des Kernels | `HIT`, `STALE`, `MISS (reason)`, `BYPASS (reason)` am Ursprung |
| `cache-control`, `etag`, `vary` | der Kernel | was der Ursprung erlaubt hat ([Seiten am Edge cachen](seiten-am-edge-cachen.md)) |

```bash
curl -sI https://www.example.com/news | grep -i -E '^(cf-cache-status|age|cf-ray|x-exp-cache|cache-control|etag)'
```

`DYNAMIC` auf einer anonymen Seite bedeutet, dass keine Cache Rule sie cachebar gemacht hat; `BYPASS` bedeutet, dass
eine Regel oder eine `private`-Antwort sie ferngehalten hat; immer wieder `MISS` auf derselben Seite bedeutet, dass sich
der Cache-Schlüssel ändert (ein Query-String, ein Cookie im Schlüssel).

## Analysen und Logs

- **Cache- und Sicherheitsanalysen** im Dashboard zeigen die Trefferquote, die häufigsten ungecachten Pfade und was die
  WAF- und Rate-Limiting-Regeln getroffen haben. Bei den häufigsten ungecachten Pfaden hilft eine zusätzliche Cache Rule
  oder ein Rate Limit am meisten.
- **Web Analytics** (ein Skript im Seitenlayout, oder automatisch für Websites über den Proxy) zählt Besuche ohne
  Cookies. Exponential hat einen eigenen Aufrufzähler und eigene Statistiken
  ([Seitenaufrufe zählen](../seitenaufrufe-zaehlen.md)); die beiden zählen unterschiedlich, da gecachte Seiten den
  Kernel nie erreichen.
- **Logpush** (in Tarifen, die es haben) sendet die Anfragelogs des Edges in einen Bucket (R2, S3) oder einen Log-Dienst.
  Felder, die sich lohnen: `RayID`, `ClientIP`, `ClientRequestHost`, `ClientRequestPath`, `EdgeResponseStatus`,
  `CacheCacheStatus`, `OriginResponseStatus`, `OriginResponseDurationMs`, `SecurityAction`.
- **Eine Anfrage in beiden Logs finden:** Protokollieren Sie `CF-Ray` auch am Ursprung (Apache `%{CF-Ray}i`, nginx
  `$http_cf_ray`), damit ein Fehler, den ein Besucher mit einer Ray-ID meldet, zur Zeile des Webservers führt und von
  dort zum Fehlerlog des Kernels und seiner Referenz ([Fehler anhand der Referenz finden](../fehler-anhand-der-referenz-finden.md)).
- Logs enthalten die Adressen von Besuchern: Bewahren Sie sie nur so lange auf, wie Ihre Datenschutzerklärung es sagt.

## Fehler von Cloudflare

| Code | Bedeutung | Prüfen Sie |
|---|---|---|
| `520` | der Ursprung hat etwas geantwortet, das Cloudflare nicht verwenden konnte (leer, zu viele Header) | das Fehlerlog des Webservers; sehr große `Set-Cookie`- oder Tag-Header |
| `521` | der Ursprung hat die Verbindung abgelehnt | der Webserver oder Velocity läuft nicht, oder die Firewall sperrt die Adressbereiche von Cloudflare |
| `522` / `523` | keine Verbindung zum Ursprung | Routing, Firewall, ein Tunnel, der nicht läuft |
| `524` | der Ursprung hat nicht rechtzeitig zu antworten begonnen | lange Anfragen: Importe, Exporte, riesige Listen; führen Sie sie an der Konsole oder als Jobs aus |
| `525` / `526` | TLS zum Ursprung fehlgeschlagen / das Zertifikat des Ursprungs ist nicht gültig | das Zertifikat des Ursprungs (Full (strict)) |

Der Header `Cache-Tag` hat bei Cloudflare eine Größengrenze; eine Seite, die sehr viele Objekte auflistet, trägt viele
Tags. Werden solche Seiten abgelehnt oder verlieren sie ihre Tags, nehmen Sie sie mit einer kurzen Edge-Lebensdauer vom
Leeren nach Tag aus.

## Änderungen, die Sorgfalt brauchen

- **Die Adressbereiche von Cloudflare** ändern sich von Zeit zu Zeit. Sie stehen in `TrustedProxies[]` (oder im
  Real-IP-Modul des Webservers), in den `trust`-Zeilen des Request Shields und in der Firewall des Ursprungs:
  Aktualisieren Sie alle zusammen.
- **Regeln vor Deployments:** Ein neuer Pfad einer Erweiterung, der Seiten personalisiert, muss in der Umgehungsliste
  der Cache Rule stehen, bevor die Erweiterung bereitgestellt wird.
- **Leeren nach Deployments:** Eine Designänderung (Templates, Stylesheets) ändert Seiten ohne Veröffentlichung. Leeren
  Sie nach einem solchen Deployment die Zone (oder das Präfix der Website), nachdem die Caches des Ursprungs geleert sind
  (`./console exp:velocity deploy`, dann `./console ext:exp_proxy_purge:purge --all`).
- **Development Mode** bei Cloudflare umgeht den Cache für einige Stunden; schalten Sie ihn ein, während Sie eine
  Designänderung testen, nicht als Lösung.
- Führen Sie in Ihrer Betriebsdokumentation eine kurze Liste der Regeln der Zone mit dem Grund für jede. Das Dashboard
  von Cloudflare sagt der nächsten Person nicht, warum eine Regel da ist.

## Checkliste

**DNS und TLS**

- [ ] Die Namen der Website über den Proxy; Mail- und Nicht-HTTP-Namen nur DNS; kein Eintrag verrät die Adresse des Ursprungs
- [ ] SSL/TLS-Modus Full (strict); das Zertifikat des Ursprungs gültig (Origin CA oder öffentlich)
- [ ] HSTS an einer Stelle gesetzt, mit einer Lebensdauer, die Sie meinen
- [ ] Der Ursprung nur von Cloudflare erreichbar (Firewall, Tunnel oder Authenticated Origin Pulls)
- [ ] `TrustedProxies[]` / Real-IP-Modul und der Request Shield sehen die Adresse des Besuchers

**Caching und Leeren**

- [ ] Der Kernel sendet öffentliche Header nur an anonyme Besucher (HTTP-Cache oder `OnlyForAnonymous`)
- [ ] Die Cache Rule umgeht `is_logged_in`, das Sitzungs-Cookie, `/user/`, `/shop/`, `/content/edit`, `/content/action`, `/api/` und Ihre eigenen persönlichen Pfade
- [ ] Angemeldet in einem Browser: Jede Seite zeigt Ihr Benutzermenü
- [ ] `exp_proxy_purge` mit `Type=cloudflare` eingeschaltet; `ext:exp_proxy_purge:test` besteht; eine Veröffentlichung macht aus `HIT` ein `MISS`
- [ ] Der Cron-Teil `exp_proxy_purge` läuft

**Sicherheit**

- [ ] Verwaltete WAF-Regeln an, mit einem Skip für den Rich Text der Administration
- [ ] Rate Limits für Anmeldung, Registrierung, Passwort zurücksetzen, Suche und Sprachwechsel
- [ ] Bot-Einstellungen gegen Apps, Monitore, Zahlungsrückrufe und Webhooks geprüft
- [ ] Die Administration hinter Access oder zumindest nach Netz beschränkt; Zwei-Faktor-Anmeldung in Exponential

**Betrieb**

- [ ] Ein Token mit geringsten Rechten pro Aufgabe, keines in einem Repository
- [ ] Monitore auf `/api/content/v1/health/ready` (oder eine Seite) pro Knoten
- [ ] `CF-Ray` am Ursprung protokolliert
- [ ] SPF, DKIM und DMARC für die Domain, von der die Website sendet

## Verwandte Seiten

- [Cloudflare beim Veröffentlichen leeren](leeren.md)
- [Sicherheit](sicherheit.md)
- [Sicherheit und Audit](../sicherheit-und-audit.md)
- [Betrieb einer Website](../betrieb-einer-website.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

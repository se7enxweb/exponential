---
title: Sicherheit mit Cloudflare für Exponential - WAF, Rate Limiting, Bots, Turnstile, Access, Tunnel und mTLS
audience: admin, hosting, developer
summary: Die Sicherheitsfunktionen von Cloudflare für eine Exponential-Website nutzen - verwaltete WAF-Regeln und der Rich-Text-Editor, eigene Regeln für die Anmeldung, die Administration und die API, Rate-Limiting-Regeln für Anmeldung, Suche und Sprachwechsel mit einem echten Crawl-Sturm als Beispiel, Bot Fight Mode, Turnstile und die Captcha-Datentypen, die Exponential mitliefert, Zero Trust Access vor dem Admin-Siteaccess, Cloudflare Tunnel statt offener Ports, mTLS für Maschinen-Clients der API und wie all das mit dem Request Shield zusammenarbeitet.
keywords: Cloudflare, WAF, verwaltete Regeln, OWASP, eigene Regeln, Rate Limiting, Brute Force, /user/login, Admin-Siteaccess, /api/, /api/graphql, OAuth-Token, switchlanguage, content/search, Crawl-Sturm, Bot Fight Mode, Super Bot Fight Mode, Managed Challenge, Turnstile, Captcha, hCaptcha, reCAPTCHA, Zero Trust, Access, Cf-Access-Jwt-Assertion, Cloudflare Tunnel, cloudflared, mTLS, API Shield, Client-Zertifikat, exp_request_shield, Request Shield, trust, managed rules, custom rules, rate limiting, crawl storm, client certificate
type: guide
---
# Sicherheit

[Cloudflare-Anleitung](README.md) · Zurück: [Cloudflare beim Veröffentlichen leeren](leeren.md) · Weiter: [Speicher und Medien](speicher-und-medien.md)

Cloudflare hält Verkehr auf, bevor er den Ursprung etwas kostet; Exponential entscheidet, was eine Anfrage tun darf,
sobald sie ankommt (Rollen und Richtlinien, das Formular-Token, die Zwei-Faktor-Anmeldung, API-Scopes, der Request
Shield). Nutzen Sie beides: den Edge für Menge und bekannte Angriffe, Exponential für alles, was den Benutzer kennen muss.

## Inhalt

1. [Vorab: die Adresse des Besuchers](#vorab-die-adresse-des-besuchers)
2. [Verwaltete WAF-Regeln](#verwaltete-waf-regeln)
3. [Eigene Regeln für Exponential](#eigene-regeln-für-exponential)
4. [Rate-Limiting-Regeln](#rate-limiting-regeln)
5. [Ein echter Fall: ein Crawl-Sturm auf Sprachwechsel und Suche](#ein-echter-fall-ein-crawl-sturm-auf-sprachwechsel-und-suche)
6. [Bots](#bots)
7. [Turnstile und Captchas in Formularen](#turnstile-und-captchas-in-formularen)
8. [Zero Trust Access vor der Administration](#zero-trust-access-vor-der-administration)
9. [Cloudflare Tunnel statt offener Ports](#cloudflare-tunnel-statt-offener-ports)
10. [mTLS für Maschinen-Clients der API](#mtls-für-maschinen-clients-der-api)
11. [Cloudflare und der Request Shield zusammen](#cloudflare-und-der-request-shield-zusammen)

## Vorab: die Adresse des Besuchers

Jede Regel am Ursprung (der Request Shield, die Drosselung der Anmeldung, die Logs) braucht die echte Adresse des
Besuchers, nicht die von Cloudflare: [Die echte Adresse des Besuchers](dns-proxy-und-tls.md#die-echte-adresse-des-besuchers).
Erledigen Sie das zuerst.

## Verwaltete WAF-Regeln

- Schalten Sie das **Cloudflare Managed Ruleset** ein, und das **OWASP Core Ruleset**, wenn Ihr Tarif es hat, zuerst im
  Modus "log".
- Die Administration sendet HTML: Der Online-Editor sendet Rich Text, Template- und Einstellungsseiten senden Markup.
  OWASP-Regeln melden das als Cross-Site-Scripting. Fügen Sie nur für die Administration ein **Skip** hinzu: ihren Host
  (`admin.example.com`) oder ihren Pfad (`/admin/`), am besten nur für Anfragen, die auch
  [Access](#zero-trust-access-vor-der-administration) bestanden haben.
- Formulare im Frontend, die Rich Text annehmen (Kommentare, Forenbeiträge), brauchen dieselbe Prüfung: Lesen Sie das
  Log, bevor Sie von "log" auf "block" umstellen.

## Eigene Regeln für Exponential

Pfade, auf die es ankommt (mit einem Siteaccess im Pfad beginnen sie mit `/<siteaccess>/`):

| Pfad | Was |
|---|---|
| `/user/login`, `/user/register`, `/user/forgotpassword`, `/user/activate` | Anmeldung, Registrierung, Passwort zurücksetzen |
| `/content/action`, `/content/edit`, `/content/collectedinfo` | Bearbeiten und Formulare im Frontend, Informationssammlung |
| `/switchlanguage/to/` | Sprachwechsel zwischen Siteaccesses |
| `/content/search` | die eingebaute Suche |
| `/api/` | `index_rest.php`: die Inhalts-API (`/api/content/v1`), GraphQL (`/api/graphql`), OAuth-Tokens (`/api/auth/v1/oauth/token`), REST v1/v2 (`/api/ezp/v1`, `/api/ezp/v2`) |
| `/oauth/authorize` | die OAuth-Autorisierungsseite für Apps |
| die Administration | ihr eigener Host oder `/admin` (der Name des Admin-Siteaccess) |

Beispiele (Security > WAF > Custom rules):

- **Administration nur aus Ihrem Land oder Netz** (wenn Sie Access nicht verwenden):
  `(http.host eq "admin.example.com") and not ip.src in {192.0.2.0/24}` → Block.
- **Die API nach Land sperren** ist meist zu grob; bevorzugen Sie die [Rate Limits](#rate-limiting-regeln) und die
  eigenen Einstellungen der API (`graphql.ini Introspection=signed-in` hält das Schema für angemeldete Anfragen zurück).
- **Methoden:** `(http.request.uri.path eq "/user/login" and not http.request.method in {"GET" "POST"})` → Block.
- **Formulare von außen:** `(http.request.method eq "POST" and starts_with(http.request.uri.path, "/user/register"))`
  → Managed Challenge; das nutzt die Challenge-Plattform von Cloudflare (dieselbe wie Turnstile), ohne Änderung an
  Exponential.

Halten Sie eine Challenge von `/api/` fern: Apps und serverseitige Programme können keine Challenge beantworten.

## Rate-Limiting-Regeln

Gezählt pro Besucheradresse (und pro Pfad, wo die Regel es sagt), am Edge:

| Regel | Trifft | Vorschlag für den Anfang | Aktion |
|---|---|---|---|
| Anmeldung | `POST` an `/user/login`, `/admin/user/login`, `/api/auth/v1/oauth/token` | 10 pro Minute | Block für 10 Minuten |
| Registrierung und Passwort zurücksetzen | `POST` an `/user/register`, `/user/forgotpassword` | 5 pro 10 Minuten | Managed Challenge |
| Sprachwechsel | `/switchlanguage/to/` | 30 pro Minute | Managed Challenge |
| Suche | `/content/search` | 30 pro Minute | Managed Challenge |
| API | `/api/` | was Ihre Apps wirklich senden, mal zwei | Block (`429`) |

- Exponential hat dahinter eigene Grenzen: `MaxNumberOfFailedLogin` sperrt ein Konto (standardmäßig aus), der
  OAuth-Passwort-Grant zählt Fehlversuche (`rest.ini PasswordGrantMaxFailures`, `PasswordGrantFailureWindow`),
  API-Schlüssel haben eine Grenze pro Minute, und der Request Shield bremst Besucher. Die Regel am Edge hält die Menge
  fern; die Regeln des Kernels kennen das Konto.
- Beginnen Sie mit "log" (oder einer hohen Schwelle), sehen Sie sich die Treffer eine Woche lang an und verschärfen Sie
  dann.
- Apps hinter einer Adresse eines Netzbetreibers (Mobilfunknetze) teilen sich eine Adresse: Halten Sie die Grenzen der
  API großzügig und lassen Sie API-Schlüssel und OAuth-Grenzen pro Client entscheiden.

## Ein echter Fall: ein Crawl-Sturm auf Sprachwechsel und Suche

Eine große Community-Website auf Exponential, mit vielen Siteaccesses für ihre Sprachen, wurde ohne jede Änderung auf
ihrer Seite fast unbenutzbar langsam. Die Logs zeigten Crawler, die die Sprachlinks jeder Seite
(`/switchlanguage/to/<siteaccess>/<path>`) für jede Seite in jeder Sprache abliefen und Suchergebnisseiten mit immer
neuen Query-Strings anfragten. Keine dieser Anfragen kann aus einem Cache kommen: Der Sprachwechsel beantwortet jede
Anfrage mit einer Weiterleitung, die von der Seite abhängt, und jede Suchanfrage ist eine neue Seite. Jede Anfrage war
eine vollständige PHP-Anfrage; die Zahl der Kombinationen war praktisch unbegrenzt.

Was half, in dieser Reihenfolge:

1. Eine **Rate-Limiting-Regel** auf `/switchlanguage/to/` und auf `/content/search`, gezählt pro Adresse, mit einer
   Managed Challenge oberhalb der Schwelle. Echte Besucher wechseln einmal die Sprache und suchen ein paar Mal; die
   Crawler blieben an der Challenge hängen.
2. Der Request Shield am Ursprung, mit Cloudflare als vertrauenswürdig eingetragen, bremst, was noch ankommt, pro echter
   Besucheradresse ([Der Request Shield](../request-shield.md)).

Dasselbe Muster passt zu jeder Seite, die nicht gecacht werden kann und sich über einen Parameter vervielfachen lässt:
Suche, Filter mit vielen Kombinationen, Kalenderansichten weit in die Zukunft, Druck- und PDF-Ansichten.

## Bots

- **Bot Fight Mode** (und Super Bot Fight Mode in bezahlten Tarifen) fordert automatisierten Verkehr für die ganze Zone
  heraus oder sperrt ihn. Prüfen Sie, dass weiterhin ankommt, was ankommen muss: Apps und Programme, die `/api/`
  nutzen, Uptime-Monitore, die Rückrufe Ihres Zahlungsanbieters, Absender von Webhooks und die Suchmaschinen-Crawler,
  die Sie wollen (verifizierte Bots werden durchgelassen). Wo der Tarif es erlaubt, nehmen Sie `/api/` und die Pfade
  für Rückrufe aus.
- **KI-Crawler:** Cloudflare kann bekannte KI-Crawler gesondert sperren und eine `robots.txt` ausliefern, die sie
  nennt; die eigene `robots.txt` von Exponential bleibt, wo sie ist.
- **Crawl-Budget:** Der Edge-Cache beantwortet wohlerzogene Crawler bei anonymen Seiten;
  [Edge-Caching](seiten-am-edge-cachen.md) hilft gegen Crawl-Last mehr als jede Sperre.

## Turnstile und Captchas in Formularen

**Was Exponential mitliefert:** die Erweiterungen `hcaptcha` und `recaptcha` (von der `composer.json` im
Wurzelverzeichnis verlangt), jede mit einem Datentyp, den Sie einer Inhaltsklasse als Attribut hinzufügen. Ein
Formular dieser Klasse (ein Feedback- oder Kontaktformular, ein Kommentar) verlangt dann beim Absenden das Captcha.

**Cloudflare Turnstile ist nicht eingebaut.** Es gibt keinen Turnstile-Datentyp. Drei Wege, es zu nutzen:

1. **Ohne Code: eine Challenge-Regel.** Eine eigene WAF-Regel mit **Managed Challenge** auf dem `POST`-Pfad des
   Formulars (`/content/action`, `/user/register`) oder auf der Formularseite nutzt die Challenge von Cloudflare, also
   die Technik von Turnstile, am Edge. In Exponential ändert sich nichts. Besucher, die einmal bestanden haben, werden
   für die Gültigkeitsdauer der Freigabe nicht erneut gefragt.
2. **Das Widget im Template, geprüft durch Ihren eigenen Code.** Fügen Sie das Turnstile-Skript und
   `<div class="cf-turnstile" data-sitekey="...">` in das Template des Formulars ein. Das Widget allein schützt nichts:
   Das Token, das es hinzufügt (`cf-turnstile-response`), muss auf dem Server mit dem geheimen Schlüssel gegen
   `https://challenges.cloudflare.com/turnstile/v0/siteverify` geprüft werden. Dafür braucht es PHP: einen eigenen
   Datentyp (der Datentyp `hcaptcha` ist ein gutes Vorbild; seine Prüf-URL und das gesendete Feld sind die Teile, die
   sich unterscheiden) oder eine Prüfung in Ihrem Modul. Legen Sie das Geheimnis im Geheimnisspeicher des Kernels ab,
   nicht in einer INI-Datei.
3. **Verwenden Sie hCaptcha oder reCAPTCHA** wie mitgeliefert und die Challenge-Regeln von Cloudflare am Edge.

## Zero Trust Access vor der Administration

Cloudflare Access stellt eine Anmeldung (Ihr Identitätsanbieter, Einmal-PIN per Mail) vor einen Host oder einen Pfad,
bevor eine Anfrage Exponential erreicht.

- **Anwendung:** eine selbst gehostete Anwendung für `admin.example.com` oder für `www.example.com/admin`, wenn die
  Administration ein Siteaccess unter einem Pfad ist. Ein eigener Host ist leichter zu schützen und vom Caching
  auszunehmen.
- **Richtlinie:** die Gruppe Ihrer Mitarbeiter beim Identitätsanbieter oder ihre Maildomain; verlangen Sie bei Bedarf
  einen Gerätezustand oder ein Land.
- **Die Anmeldung von Exponential bleibt:** Access entscheidet, wer die Administration erreichen darf; Exponential
  entscheidet, was diese Personen tun dürfen. Lassen Sie die Zwei-Faktor-Anmeldung oder Passkeys auch in Exponential
  eingeschaltet ([Zwei-Faktor-Anmeldung](../zwei-faktor-anmeldung.md), [Passkeys](../passkeys.md)).
- Exponential liest den Header `Cf-Access-Jwt-Assertion` nicht und meldet Benutzer nicht über Access an (Single Sign-on
  über Access ist nicht eingebaut). Wenn Sie sich allein auf Access verlassen, stellen Sie auch sicher, dass der Ursprung
  nicht an Access vorbei erreichbar ist ([Den Ursprung abschotten](dns-proxy-und-tls.md#den-ursprung-abschotten)), oder
  prüfen Sie den Header im Webserver.
- Pfade, die die Administration von außen braucht (die Vorschau der öffentlichen Website im Editor, die Hilfeseiten,
  die sie öffnet), bleiben auf dem öffentlichen Host. Aufgaben auf dem Server (`./console`, Cron-Teile) laufen gar nicht
  über Cloudflare.

## Cloudflare Tunnel statt offener Ports

`cloudflared` auf dem Ursprung öffnet eine ausgehende Verbindung zu Cloudflare; der Webserver lauscht nur auf Loopback,
und kein Web-Port ist zum Internet hin offen.

- Richten Sie den Tunnel auf den lokalen Webserver (`https://localhost:443` mit `noTLSVerify` für das eigene
  Zertifikat des Ursprungs, oder `http://localhost:80`) oder auf den lokalen Port von Velocity.
- Anfragen kommen nun von `127.0.0.1`, dem `TrustedProxies[]` standardmäßig vertraut. Setzen Sie
  `ClientIpByCustomHTTPHeader=CF-Connecting-IP` (oder `X-Forwarded-For`), und der Kernel übernimmt die Adresse des
  Besuchers aus dem Header von `cloudflared`; mit Apache oder nginx verwenden Sie deren Real-IP-Modul mit `127.0.0.1`
  als vertrauenswürdigem Proxy.
- Hinter unverschlüsseltem HTTP von `cloudflared` braucht der Kernel `X-Forwarded-Proto: https` vom vertrauenswürdigen
  Loopback, um `https://`-Links zu bauen; `cloudflared` sendet es.
- Mehrere Connectors (Replikate) eines Tunnels halten ihn aufrecht, wenn ein Host ausfällt. Für gewichteten Verkehr mit
  Zustandsprüfungen über mehrere Knoten geben Sie jedem Knoten einen eigenen Tunnel und stellen sie in einen Load
  Balancer ([Cluster und Ausfallsicherheit](cluster-und-ausfallsicherheit.md)).
- SSH- und Datenbankzugriff für Mitarbeiter kann über denselben Tunnel mit Access laufen, statt über offene Ports.

## mTLS für Maschinen-Clients der API

Für Programme, die die API aufrufen (ein ERP, das Inhalte überträgt, der Importer eines Partners), kann API Shield von
Cloudflare ein Client-Zertifikat verlangen:

- Geben Sie diesen Programmen einen eigenen Host (`api.example.com`, ein Siteaccess oder `/api/` derselben Installation).
- Erstellen Sie Client-Zertifikate bei Cloudflare (SSL/TLS > Client Certificates) und schalten Sie mTLS für diesen Host
  ein.
- Eine eigene Regel sperrt `/api/` auf diesem Host, wenn `not cf.tls_client_auth.cert_verified`.
- Exponential authentifiziert weiterhin jeden Aufruf mit OAuth oder einem API-Schlüssel und prüft dessen Scopes und
  Richtlinien; mTLS entscheidet nur, wer sich verbinden darf. Browser-Apps und mobile Apps verwenden den öffentlichen
  Host ohne mTLS.

## Cloudflare und der Request Shield zusammen

Der Request Shield (`exp_request_shield`, [Der Request Shield](../request-shield.md)) läuft ganz am Anfang jeder Anfrage
am Ursprung. Hinter Cloudflare:

- muss er die Adresse des Besuchers sehen: Entweder setzt der Webserver `REMOTE_ADDR` (mod_remoteip, nginx `real_ip`),
  oder die Regeln des Shields vertrauen den Adressbereichen von Cloudflare mit `trust`;
- übernehmen die Regeln von Cloudflare die Menge; die Regeln des Shields kennen die Pfade von Exponential, seine
  Tempogrenzen und seine Browserprüfung und wirken weiter, wenn eine Anfrage den Ursprung auf anderem Weg erreicht;
- ist ein `429` oder eine Browserprüfung des Shields eine Antwort des Ursprungs: Sehen Sie sich ihren
  `cf-cache-status` einmal an und stellen Sie sicher, dass keine Cache Rule (eine, die Statuscodes cacht oder die
  Edge-TTL überschreibt) sie speichert.

## Verwandte Seiten

- [Der Request Shield](../request-shield.md)
- [CORS, Ratenlimits und der Request Shield (Headless)](../../headless/cors-ratenlimits-und-request-shield.md)
- [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)
- [Sicherheit und Audit](../sicherheit-und-audit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

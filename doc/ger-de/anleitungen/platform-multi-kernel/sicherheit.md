---
title: Sicherheit der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Das Sicherheitsmodell der Multi-Kernel Bridge - vertrauenswürdige Forwarded-Header im Modus strip-set, append oder RFC 7239 mit vertrauenswürdigen Proxys, Korrelations-IDs, Cookie-Trennung zwischen Kerneln mit Pfadbegrenzung und optionalen Präfixen, Geheimnisse nur als Verweise auf die Umgebung oder den Geheimnisspeicher, Vendor-Trennung und die Opt-in-Prinzipienprüfung, die Sicherheitsmeldungs-Sperre von Composer bleibt eingeschaltet mit dokumentierten Fork-Nachweislisten, Fehlereindämmung mit Timeouts, Circuit Breakern und einer gestalteten Fehlerseite, CSRF und Bodys unverändert durchgereicht, Code-Installationen nur über Composer.
keywords: Sicherheit, vertrauenswürdige Header, Korrelations-ID, Cookie-Trennung, Geheimnisse, Umgebungsvariablen, Geheimnisspeicher, Vendor-Trennung, Prinzipienprüfung, Sicherheitsmeldungen, Fork-Nachweisliste, Fehlerseite, security, trusted headers, X-Forwarded-For, Forwarded, RFC 7239, strip-set, append, trusted_proxies, X-Request-Id, correlation id, cookie isolation, prefix_cookies, cookie path, secrets, environment variables, secret store, expSecrets, 0640, vendor isolation, principle check, opt-in, Composer advisories, fork evidence, fork-evidence.json, advisories:refresh, audit.ignore, circuit breaker, error page, CSRF, DISALLOW_FILE_MODS, mTLS
type: guide
---
# Sicherheit

[MKB-Anleitung](README.md) · Zurück: [Caching und Leeren](caching-und-leeren.md) · Weiter: [Profile und Konformität](profile-und-konformitaet.md)

Eine zweite Anwendung hinter die Plattform zu stellen, darf keinen Weg an ihr vorbei öffnen. Die Regeln der Bridge:

## Vertrauenswürdige Header

Ein Upstream glaubt den Forwarded-Headern, die er erhält, daher darf ein Client sie nie setzen können. Die Bridge baut
sie selbst, in einem von drei Modi (`forwarded.mode`):

| Modus | Was den Upstream erreicht |
|---|---|
| `strip-set` (Standard) | Jeder Header `X-Forwarded-*`, `Forwarded`, `X-Exp-*`, `X-Request-Id` und `X-Correlation-Id` des Clients wird verworfen; danach werden die kanonischen Werte aus dem gesetzt, was die Plattform weiß |
| `append` | Wie strip-set, außer dass, wenn der Hop, der die Plattform erreicht hat, ein vertrauenswürdiger Proxy ist (`forwarded.trusted_proxies`), dessen Kette `X-Forwarded-For` erhalten bleibt und der Client angehängt wird |
| `rfc7239` | Entfernen, dann ein Header `Forwarded` (RFC 7239) plus die Header `X-Exp-*` |

Tragen Sie Ihren Load Balancer oder Ihr CDN in `forwarded.trusted_proxies` ein, so wie die Plattform selbst ihnen
vertraut (siehe [Forwarded-Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)). Die
Identitäts-Header (`X-Exp-Kernel-Identity` und die anderen `X-Exp-*`) werden immer aus der Anfrage des Clients entfernt,
auch für Routen, die der Webserver selbst beantwortet (`routing: edge`), sodass eine Zusicherung nur von der Plattform
kommen kann.

Jede Anfrage über Proxy trägt eine Korrelations-ID (`X-Request-Id`): Sie steht in der Anfrage an den Upstream, in der
Logzeile und auf der Fehlerseite, sodass eine ID eine Anfrage durch jeden Kernel begleitet.

## Cookie-Trennung

- Die Sitzungs- und Anmelde-Cookies der Plattform (`PHPSESSID`, `eZSESSID*`, `IBX_SESSION_ID*`, `REMEMBERME`,
  `is_logged_in`) werden nie an einen Upstream gesendet. Kernel im Prozess sehen sie ebenfalls nie.
- Die Cookies eines Upstreams sind auf seinen öffentlichen Pfad begrenzt, sodass die Cookies des Blogs nicht zum Shop
  wandern.
- Mit `prefix_cookies: true` erreichen die Cookies einer Instanz den Besucher mit dem Instanznamen als Präfix und kehren
  ohne Präfix und allein zurück; nötig, wenn ein Upstream denselben Cookie-Namen wie die Plattform verwendet (das
  `eZSESSID` eines Exponential-Ziels).
- Die Konformitätsregeln prüfen die Cookie-Begrenzung bei jeder Instanz über Proxy.

## Geheimnisse

Geheimnisse sind nur Verweise: `%env(...)%` oder der [Geheimnisspeicher](../../funktionen/6.0/geheimnisspeicher.md), nie
literale Werte in der Konfiguration. `kernel:add` gibt die zu setzenden Umgebungsvariablen aus und schreibt erzeugte
Schlüssel und Salts als Dateien unter `var/multi-kernel/secrets/` mit Modus 0640, lesbar für den Pool-Benutzer. Eine
Instanz, deren Geheimnis sich nicht auflösen lässt, fällt allein aus: Die Konfiguration wird je Instanz aufgelöst, wenn
diese Instanz zum ersten Mal verwendet wird, sodass ein defektes Geheimnis nie die Plattform lahmlegt.

## Opt-in und Vendor-Trennung

- **Nur Opt-in.** Kein Plattform-Paket verlangt das Bundle, eine Bridge oder einen fremden Kernel; die
  Prinzipienprüfung des Doctors (`Doctor\PrincipleCheck`) schlägt fehl, wenn eines es tut, und dasselbe Gate läuft in
  der CI des Bundles und jeder Bridge.
- **Vendor-Trennung.** Ein Kernel über Proxy hat ein eigenes Composer-Projekt. Der Doctor prüft, dass der Autoloader der
  Plattform nie hineinzeigt, und vergleicht die Bibliotheksversionen, die ein Kernel im Prozess mitbringt, mit denen der
  Plattform.
- **Code nur über Composer.** WordPress im Prozess läuft mit `DISALLOW_FILE_MODS` und abgeschaltetem automatischem
  Updater; `exponential:kernel:run` weist Code-Installationen über die fremden Kommandozeilen zurück (wp-cli, die
  Joomla-Konsole ...). Die erzeugten Webserver-Regeln für WordPress liefern nur seine statischen Dateien aus, nie sein
  PHP.

## Sicherheitsmeldungen und die Fork-Nachweisliste

Die Sperre von Composer für Sicherheitsmeldungen bleibt in jedem Projekt eingeschaltet. Wo ein Projekt eine
Sicherheitsmeldung ignorieren muss, weil 7x einen Fork pflegt, der sie behebt, ist das Ignorieren ein dokumentierter
Fork-Nachweis: Jeder Eintrag nennt die Sicherheitsmeldung, das Paket und die Fork-Version von 7x, die sie behebt
("Fixed in", "Resolved in", "Not affected and hardened in", "Not applicable to" `se7enxweb/<package> <version>`).

- `exponential:kernel:doctor` vergleicht `config.policy.advisories.ignore-id` und `config.audit.ignore` des Projekts mit
  der dokumentierten Liste (`Resources/advisories/fork-evidence.json` im Bundle).
- `exponential:kernel:advisories:refresh --from=<composer.json file or https URL>` baut diese Liste neu in
  `config/exponential_multi_kernel/fork-evidence.json`, die der Doctor dann bevorzugt. Der Befehl übernimmt nur
  Einträge, die die Fork-Version nennen, weist eine Quelle zurück, deren zwei Listen sich unterscheiden, und ändert nie
  die `composer.json` des Projekts.
- Auf 2.5 trägt die eigene `composer.json` des Branches dieselbe dokumentierte Liste, unverändert aus den
  Nexus-Projekten kopiert und nur von dort aktualisiert.

## Eindämmung

- **Im Prozess:** Ein Zustandsschutz stellt nach jedem Aufruf die Superglobals, das Arbeitsverzeichnis, die Handler, die
  Locale, die Zeitzone, die ini-Werte, die Sitzungsreferenz und die Ausgabepuffer der Plattform wieder her; jedes
  `Throwable` aus dem Kernel wird abgefangen und in die gestaltete Fehlerseite umgewandelt; `exit` und `wp_die()` von
  WordPress werden ebenfalls abgefangen. Kernel, die den PHP-Prozess mit einem fatalen Engine-Fehler beenden können,
  laufen über Proxy.
- **Über Proxy:** Verbindungs- und Lese-Timeouts je Ziel, ein Circuit Breaker je Ziel (`transport.breaker`, Standard
  `5/30/60`) und eine leere Antwort nach einem fatalen Fehler oder `exit()` unter PHP-FPM, alles umgewandelt in die
  gestaltete Fehlerseite der Plattform mit der Korrelations-ID. Andere Routen liefern weiter aus.
- **Bodys und CSRF:** Request-Bodys und Header außer den Vertrauens-Headern gehen unverändert durch, sodass CSRF-Tokens
  funktionieren. Response-Bodys werden unverändert durchgereicht; Umschreiben ist je Route Opt-in (`rewrite_body: true`).
- **HTTP-Upstreams über das Netzwerk:** Verwenden Sie die mTLS-Optionen (`transport.tls`: `cafile`, `local_cert`,
  `local_pk`, `peer_name`, als Dateipfade).

Siehe auch: [Identität](identitaet.md) · [Fehlersuche](fehlersuche.md) · [Sicherheit und Audit](../sicherheit-und-audit.md)

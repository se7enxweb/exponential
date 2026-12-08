# Sicherheitsmodell

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

`react_media` stellt neben PHP einen zweiten Renderer (Node.js). Sein Sicherheitsmodell ist kurz: Der Dienst liest
nur, nur anonym, nur über Loopback, und jede Änderung läuft genau wie beim PHP-Design über den Kernel. Diese Seite nennt
jede Regel, die Stelle im Code, die sie durchsetzt, und worauf Sie beim Erweitern des Dienstes achten.

## Erreichbarkeit

| Regel | Wo |
|---|---|
| Lauscht nur auf einer Loopback-Adresse (`127.0.0.1`, `::1`, `localhost`); jeder andere Host wird beim Start abgelehnt, außer mit `EXP_SSR_ALLOW_PUBLIC=1` | `readConfig()` in `ssr/src/lib.ts` |
| `EXP_SSR_ALLOW_PUBLIC=1` ist für eine private Adresse zwischen Webknoten oder ein Container-Netz gedacht, nie für eine öffentliche Schnittstelle | Ihre Firewall |
| `EXP_SSR_SITE_URL` muss ein Origin sein (`https://host`), `EXP_SSR_SITEACCESS` Buchstaben, Ziffern und Unterstrich | `readConfig()` |
| Läuft als eigener Benutzer der Site; die systemd-Unit ergänzt `NoNewPrivileges`, `ProtectSystem=strict`, `ProtectHome=read-only`, `PrivateTmp`, `RestrictAddressFamilies`, `RestrictNamespaces`, `MemoryMax=512M` | `ssr/systemd/exp-react-ssr@.service` |
| Die Unit von vcc läuft als Benutzer der Site, nie als root, mit `NoNewPrivileges`, `ProtectSystem=full`, `PrivateTmp` | vcc |

Die Front leitet unterhalb des Präfixes nur `GET` und `HEAD` sowie das Bundle unterhalb von `<prefix>/_ssr/` weiter.
`POST /_ssr/purge` hat keine Authentifizierung und verlässt sich auf Loopback; leiten Sie es nie von einer öffentlichen
Front weiter.

## Nur lesen, nur anonym

- Jeder `POST` geht an PHP (`X-Exp-SSR-Reason: method`). Formulare senden mit Action und Feldnamen von media an den
  Kernel; der Kernel prüft Formular-Tokens, Richtlinien und Workflows.
- Seiten werden aus anonymen API-Lesezugriffen gerendert (oder mit einem öffentlichen Leseschlüssel, der nur lesen
  darf); eine Seite im Cache enthält deshalb nur öffentliche Inhalte und darf zwischen Besuchern geteilt werden.
- Ein Besucher mit Sitzungscookie (`eZSESSID...` oder `is_logged_in`) bekommt dieselbe öffentliche Seite mit
  `Cache-Control: private, no-store`.
- Seiten, die für eine Sitzung gezeichnet werden (Anmeldung, Profil, Registrierung, Warenkorb, Merkliste), werden
  **mit dem eigenen Cookie des Besuchers** vom Sitzungsendpunkt gelesen und nie gecacht; die Kernel-Sitzung bleibt die
  einzige Wahrheit. Ihre Antworten sind `private, no-store`, und das `Set-Cookie` des Kernels wird weitergegeben.
- Der API-Antwortcache behält nur erfolgreiche anonyme Lesezugriffe: kein `Authorization`, kein `Cookie`, keine
  Mutation, keine Fehler (`cacheKey()`, `cacheable()` in `ssr/src/apicache.ts`).

## Ausgabe-Kodierung

- React maskiert jeden Text und jedes Attribut.
- Rich Text ist das gerenderte HTML des Kernels aus der API, eingefügt mit `dangerouslySetInnerHTML`. Behandeln Sie es
  als vertrauenswürdige Ausgabe des Kernels; geben Sie nie Eingaben von Besuchern durch dieselbe Komponente.
- Links aus Blockparametern laufen durch `linkHref()` in `lib.ts`, das `javascript:`, `vbscript:` und `data:` verwirft.
- Die Hydrationsdaten schreibt `jsonForScript()`, das `<`, `>`, `&`, U+2028 und U+2029 maskiert.
- `serveAsset()` in `server.ts` normalisiert den Pfad, liefert nur unterhalb von `dist/client/assets/` aus und nur
  `.js`, `.css` und `.map` mit ihren Typen (alles andere als `application/octet-stream`).

## CSRF und Inline-Bearbeitung

Der Dienst hält kein Formular-Token. Der Inline-Editor (`ssr/src/edit/index.ts`, nur für angemeldete Benutzer geladen)
liest das Token der PHP-Seite und sendet es als `X-CSRF-Token` mit jeder Anfrage an `<prefix>/graphql/query`. Der
Kernel führt eine Mutation nur mit diesem Token aus. Ein Formular-Token wird nie in eine gecachte Seite geschrieben.

## Webhooks

`POST /_ssr/webhook` existiert nur mit `EXP_SSR_WEBHOOK_SECRET`. Der Empfänger von `@exponentialcms/client` prüft die
HMAC-SHA256-Signatur (`X-Exponential-Signature: sha256=<hex>` über `X-Exponential-Timestamp + "." + body`) und den
Zeitstempel, verwirft bereits verarbeitete Zustellungen (Antwort `200 duplicate`) und lehnt Inhalte über 1 MiB ab
(`413`). Erneuern:

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

## Schlüssel und Geheimnisse

| Geheimnis | Liegt in | Nie in |
|---|---|---|
| Öffentlicher Leseschlüssel (`EXP_SSR_API_KEY`) | der Umgebungsdatei des Dienstes | Repositories, Images, dem Browser-Bundle |
| Webhook-Geheimnis (`EXP_SSR_WEBHOOK_SECRET`) | der Umgebung des Dienstes; der Kernel hält seine Kopie im Geheimnisspeicher | Einstellungsdateien |
| Schlüssel des Request Shield (`var/request-shield/cache/self.key`) | der Installation, lesbar für den Benutzer der Site | Umgebungsdateien, anderen Hosts |

## Content Security Policy

Der Dienst setzt keine CSP; senden Sie sie von der Front. Eine React-Seite braucht `script-src 'self'` für den
Farbmodus-Schutz von media, die verlinkten Skripte von media und das Bundle unterhalb von `<prefix>/_ssr/assets/`. Die
eingebetteten JSON-Blöcke (`exp-react-data`, `exp-cc-config`, JSON-LD) sind Daten, keine Skripte.

## Siehe auch

- [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md)
- [Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Ereignisse, Webhooks und Subscriptions](../ereignisse-und-webhooks.md)
- [Sicherheit und Audit](../../anleitungen/sicherheit-und-audit.md)

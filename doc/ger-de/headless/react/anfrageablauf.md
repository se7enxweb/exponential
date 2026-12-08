# Anfrageablauf: Frontend, SSR-Dienst, PHP-Rückfall
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Diese Seite verfolgt eine Besucheranfrage vom Webserver zum SSR-Dienst und, wenn nötig, zurück zu PHP. Sie behandelt
die drei mitgelieferten Frontends (vcc unter Plesk, das node-Modul von Velocity, einfaches nginx mit systemd) und
welche Anfragen Node nie erreichen.

## Der Weg einer Seite

```text
Besucher ──> Frontend (Plesk-nginx über vcc | node-Modul von Velocity | nginx-Snippet)
               │ GET/HEAD unterhalb des Präfixes, keine statische Datei, kein X-Exp-SSR: off
               v
            SSR-Dienst 127.0.0.1:7390 (ssr/dist/server.js)
               │ Seitencache HIT/STALE ─────────────────────────────> 200 X-Exp-Render: react-ssr
               │ MISS: API-Abfragen (GraphQL, X-Siteaccess) + Darstellung
               │ abgelehnt oder fehlgeschlagen: 501/503 X-Exp-SSR: pass
               v
            Frontend liefert PHP media für dieselbe Anfrage ────────> X-Exp-Render: php-fallback
```

## Was das Frontend an Node schickt

| Anfrage | Geht an |
|---|---|
| `GET` oder `HEAD` unterhalb des Präfixes (`/react/...`) | den SSR-Dienst |
| das Browser-Paket des Dienstes unterhalb von `<prefix>/_ssr/` (`/react/_ssr/assets/*.js`) | den SSR-Dienst, gleich welche Endung |
| jede andere Methode (`POST`, `PUT` ...) | PHP |
| eine Anfrage mit `X-Exp-SSR: off` | PHP (so fragen der Paritätsvergleich und der Dienst selbst) |
| eine statische Datei unterhalb des Präfixes, die auf der Platte liegt | der Webserver liefert die Datei |
| ein anderer Pfad mit einer Endung statischer Dateien | PHP, nie Node |
| Pfade außerhalb des Präfixes | wie bisher (PHP, statische Dateien) |

Der Dienst selbst leitet nichts weiter: Er erhält die Header des Besuchers (`Cookie`, `Accept-Language` ...) sowie
`X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host` und eine `X-Request-Id`, die er in Antwort und Protokoll
übernimmt.

## Im Dienst

`handle()` in `ssr/src/server.ts` arbeitet in dieser Reihenfolge:

1. `/_ssr/health`, `/_ssr/purge` (POST), `/_ssr/webhook` (POST) und `<prefix>/_ssr/assets/*` werden direkt bedient.
2. `declineReason()`: eine andere Methode als `GET`/`HEAD` (`method`), `X-Exp-SSR: off` (`off`) oder ein
   Query-String (`query`, außer auf der Suchseite, die ihn wie media ignoriert).
3. `parseRequestPath()` teilt die Adresse in den URL-Alias innerhalb des Siteaccess und seine View-Parameter; eine
   Adresse außerhalb des Präfixes wird abgelehnt (`outside prefix`), View-Parameter ebenso (`view parameters`), außer
   auf `content/search`.
4. Modulseiten: Eine Seite, die nicht in `enabledModules` steht, geht an PHP (`module switched off`); Seiten für eine
   Sitzung (Anmeldung, Profil, Registrierung, Warenkorb, Wunschliste) werden je Anfrage mit dem Cookie des Besuchers
   gezeichnet; andere Modulseiten gehen für einen Besucher mit Sitzung an PHP (`session form`).
5. Inhaltsseiten: `cached(alias)` antwortet aus dem Seitencache oder stellt über `loadPage()` dar; Suchseiten haben
   einen eigenen Cache.
6. Eine Weiterleitung, die media senden würde (eine Autorenseite, `ng_person`), wird mit demselben `302` und Inhalt
   beantwortet.

## Die drei Frontends

| Frontend | Weiterleitung | Rückfall |
|---|---|---|
| vcc (Plesk) | ein Block `location ^~ /react/` in der `vhost_nginx.conf` der Site, zwischen `# BEGIN node-ssr` und `# END node-ssr` | die benannte Location `@exp_ssr_php`, die an das PHP der Site weiterleitet (vc-Instanz, Ziel von `vcc front` oder Apache) |
| Velocity | das Modul `node` und die Host-Option `node` (`upstream`, `prefix`, `timeout`) | Velocity führt die Anfrage erneut über seinen normalen PHP-Weg aus |
| nginx + systemd | das Snippet `location ^~ /react/` in `ssr/systemd/README.md` | `error_page 418 500 501 502 503 504 = @php` |

Unter Plesk bedient Apache PHP hinter nginx; die Route zu Node schreibt vcc in nginx, und Apache beantwortet den
Rückfall. Ein Server nur mit Apache stellt eines dieser Frontends davor.

## Die eigenen Rückfälle des Frontends

Neben der Ablehnung durch den Dienst liefert das Frontend PHP, wenn Node die Verbindung verweigert, sich nicht
innerhalb von 2 s verbindet, nicht innerhalb seiner Zeitgrenze antwortet (vcc `node_timeout` 5 s, Velocity
`timeout` 5 s, nginx `proxy_read_timeout 5s` im Snippet) oder mit einem beliebigen 5xx antwortet. Ein gestoppter
Dienst zeigt daher nie eine Fehlerseite: Die Site ist PHP media, bis Node wieder da ist.

## Siehe auch

- [Ablehnen und Rückfall auf PHP](ablehnen-und-rueckfall.md)
- [Die Renderzeit-Grenze](renderzeit-grenzen.md)
- [Betrieb mit vcc](betrieb-mit-vcc.md)
- [Betrieb hinter Velocity](betrieb-mit-velocity.md)
- [Betrieb mit systemd und nginx](betrieb-mit-systemd-und-nginx.md)

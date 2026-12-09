# Den SSR-Dienst hinter Velocity betreiben (node-Modul)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Wenn Velocity (`vc`) eine Installation allein ausliefert, ohne vorgelagertes nginx, schickt sein **node-Modul** ein
URL-Präfix an den SSR-Dienst und liefert die Seite selbst aus, wann immer der Dienst nicht kann oder nicht will. Das
Modul kommt mit dem Velocity-Release, das es enthält (Pull Request #22 von exponential-velocity, dort `docs/node.md`).
Der SSR-Dienst selbst läuft wie auf jedem anderen Server als systemd-Dienst.

## Das Modul einschalten

Im Debian-Stil, im Konfigurationsbaum (`/etc/qbix` oder das Overlay `/etc/vc` der vc-Distribution):

```sh
./console exp:velocity mod enable node       # oder: qbixctl mod:enable node
```

Das Einschalten installiert die `mods-available/node.conf` der Engine, wenn der Baum noch keine hat (eine vorhandene
bleibt), und verlinkt sie nach `mods-enabled/`:

```json
{ "Q": { "webserver": { "node": { "enabled": true, "timeout": 5 } } } }
```

## Die node-Option der Site

In der Datei der Site, `sites-available/<site>.conf`:

```json
{ "Q": { "webserver": { "hosts": { "www.example.com": {
    "root": "/var/www/example.com",
    "node": { "upstream": "127.0.0.1:7390", "prefix": "/react/", "timeout": 5 }
} } } } }
```

| Schlüssel | Bedeutung |
|---|---|
| `upstream` | `host:port` oder `unix:/pfad.sock` des SSR-Dienstes |
| `prefix` | beginnt und endet mit `/`, ist nie `/` selbst |
| `timeout` | Sekunden für den gesamten Antwortkopf; Vorgabe ist die des Moduls |
| `Q.webserver.node.static` | eine Regex-Alternation von Endungen, die nie an den Dienst gehen (ersetzt die eingebaute Liste) |

Starten Sie Velocity neu, damit es wirkt (`./console exp:velocity restart` oder `exp:velocity deploy`).

## Was wohin geht

An den Dienst: **GET und HEAD** unterhalb des Präfixes, die nicht auf eine statische Dateiendung enden (die eigenen
Dateien des Dienstes unter `<prefix>_ssr/` gehen immer), sofern die Anfrage nicht `X-Exp-SSR: off` trägt. Die Anfrage
behält ihre Header (`Cookie`, `Accept-Language` ...) und erhält `X-Forwarded-For`, `X-Forwarded-Proto`,
`X-Forwarded-Host` und eine `X-Request-Id`.

Velocity liefert die Seite selbst aus, genau wie ohne das Modul, wenn der Dienst:

- die Verbindung ablehnt oder sich nicht innerhalb von 2 Sekunden verbindet;
- seinen Antwortkopf nicht innerhalb von `timeout` vollständig gesendet hat;
- mit einem 5xx antwortet;
- mit `X-Exp-SSR: pass` oder `X-Accel-Redirect` antwortet (eine abgelehnte Seite);
- die Verbindung vor seinem Antwortkopf schließt.

Jede andere Antwort (200, 3xx, 404 ...) geht an den Besucher. Andere Methoden, andere Pfade, statische Dateien und
HTTP/2-Anfragen erreichen den Dienst nie.

## Den Dienst betreiben

Verwenden Sie die mitgelieferte Unit ([systemd und nginx](betrieb-mit-systemd-und-nginx.md)), ohne den nginx-Teil:

```bash
systemctl enable --now exp-react-ssr@<Site-Benutzer>
curl -s http://127.0.0.1:7390/_ssr/health
```

Setzen Sie `EXP_SSR_PATH_PREFIX` auf dasselbe Präfix wie die node-Option (`/react`) und `EXP_SSR_SITE_URL` auf den
Ursprung der Site.

## Prüfen

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp'
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -i '^x-exp'
systemctl stop exp-react-ssr@<Site-Benutzer>; curl -sI https://www.example.com/react/ | head -1; systemctl start exp-react-ssr@<Site-Benutzer>
```

Die erste Antwort rendert React, die zweite und dritte das PHP von Velocity: Die Seite ist in jedem Fall da.

## Velocity und vcc

Auf einem Plesk-Knoten mit dem nginx von Plesk davor übernimmt `vcc node` das Routing in nginx
([Mit vcc betreiben](betrieb-mit-vcc.md)). Das node-Modul ist der Weg für eine Installation, die Velocity allein
ausliefert. Die Tests der Engine decken es ab: `tests/unit-node-module.php` und `tests/node-module.sh`.

## Siehe auch

- [Den SSR-Dienst mit vcc betreiben](betrieb-mit-vcc.md)
- [Den SSR-Dienst mit systemd und nginx betreiben](betrieb-mit-systemd-und-nginx.md)
- [exp:velocity deploy und der Neustart der Dienste](velocity-deploy.md)
- [Der Ablehnungsvertrag und der PHP-Rückfall](ablehnen-und-rueckfall.md)
- [Velocity-Engines](../../bc/6.0/velocity-engines.md)

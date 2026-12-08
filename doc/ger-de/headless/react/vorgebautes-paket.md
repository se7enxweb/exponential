# Das vorgebaute Paket und seine festgelegte SHA-256

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jedes Release von `sevenx_themes_react` bringt seinen SSR-Dienst fertig gebaut mit: Das GitHub-Release hat eine
Datei `sevenx_themes_react-ssr-dist-<version>.tar.gz` mit dem Ordner `dist/` dieser Version. Ein Server ohne
Node.js-Werkzeuge oder ohne Weg zu npm kann React damit betreiben. Die Prüfsumme, die über die Annahme eines Downloads
entscheidet, ist Teil der getaggten Erweiterung selbst; ein Paket gilt also nur dann als vertrauenswürdig, wenn es
genau das ist, mit dem dieses Release gebaut wurde.

## Die Festlegung

```text
# extension/sevenx_themes_react/ssr/bundle.sha256 (Release 0.0.1.5)
4530f0e1600d6e2cb4b30dbc0265854e42fe456e8fdc6e4b882a58b8e6ba2514  sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz
```

- Die Datei wird im Versions-Commit direkt vor dem Tag geschrieben; Tag und Prüfsumme können sich daher nie
  unterscheiden. Tags sind dauerhaft; ein neues Paket kommt immer mit einer neuen Version.
- Die `.sha256`-Datei am GitHub-Release ist eine Hilfe für alle, die von Hand herunterladen.
- Ein Quell-Checkout ohne `ssr/bundle.sha256` hat keine Festlegung; dort bauen Sie mit `npm run build`.

## Das Paket verwenden

Zwei Teile des Systems installieren es für Sie:

| Wer | Wann | Geprüft gegen |
|---|---|---|
| Der Upgrade-Schritt `expReactUpgradeStepSsrBundle` | `./console exp:upgrade --apply` und `xne upgrade`, Stufe scripts | `ssr/bundle.sha256` des installierten Release |
| Das Site-Paket `sevenx_multisite_react` | bei der Installation, wenn npm nicht erreichbar ist oder der Build scheiterte | die SHA-256-Datei des Release neben der Datei |

Von Hand, auf einem Knoten, als Benutzer der Site:

```bash
cd extension/sevenx_themes_react
v=$(sed -n "s/.*'Version' => \"\([^\"]*\)\".*/\1/p" ezinfo.php)
curl -sSLO "https://github.com/se7enxweb/sevenx_themes_react/releases/download/v$v/sevenx_themes_react-ssr-dist-$v.tar.gz"
sha256sum -c ssr/bundle.sha256          # muss ausgeben: ... OK
mkdir -p ssr/dist && tar -xzf "sevenx_themes_react-ssr-dist-$v.tar.gz" -C ssr
```

Das Archiv enthält `dist/server.js` und den Rest des Builds; das Entpacken nach `ssr/` füllt also `ssr/dist/`.
Bevorzugen Sie den Upgrade-Schritt, der zusätzlich die unten beschriebene Marke schreibt; ein von Hand entpacktes
Paket hat keine Marke und gilt dann als Ihr eigener Build.

## Die Marke

Wenn der Upgrade-Schritt ein Paket entpackt, schreibt er die angenommene Prüfsumme nach `ssr/dist/.bundle.sha256`.
Daran unterscheidet er die Fälle:

| Zustand von ssr/dist | Der Schritt meldet | Was geschieht |
|---|---|---|
| kein `server.js` | `ssr/dist/server.js is missing` | das festgelegte Paket wird installiert |
| markiert, Marke gleich Festlegung | `ssr/dist is the pinned bundle of <version>` | nichts |
| markiert, Marke anders (ein älteres Release) | `ssr/dist is the bundle <alt>, the release pins <neu>` | das neue Paket wird installiert |
| keine Marke | `ssr/dist is a local build (no bundle mark); left as it is` | nichts: Ihr Build bleibt |

## Entpacken ohne tar

Der Schritt nutzt das System-`tar` (`/usr/bin/tar`, `/bin/tar`, `/usr/local/bin/tar`), wenn `exec()` erlaubt ist.
Andernfalls nimmt er `PharData` und stellt dafür den Stream-Wrapper `phar` (den der Kernel abgemeldet hält) nur für
das Entpacken wieder her und meldet ihn danach sofort wieder ab.

## Nach der Installation eines Pakets

Starten Sie den Dienst neu, damit er den neuen Build ausführt, und leeren Sie dann seinen Seitencache:

```bash
vcc node restart <site>                       # oder: systemctl restart exp-react-ssr@<Site-Benutzer>
curl -s http://127.0.0.1:7390/_ssr/health     # "client": true, Zähler bei null
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## Siehe auch

- [Der Upgrade-Schritt expReactUpgradeStepSsrBundle](upgrade-schritt-ssr-paket.md)
- [Den SSR-Dienst bauen](ssr-dienst-bauen.md)
- [Eine Installation mit React über xne aktualisieren](xne-upgrade.md)
- [Das Site-Paket sevenx_multisite_react](site-paket.md)
- [Sicherheitsmodell](sicherheitsmodell.md)

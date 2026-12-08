# Exponential React für Entwickler und Betrieb: Überblick
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Diese Seite erklärt, was Exponential React ist, aus welchen Teilen es besteht und wo Sie zu lesen beginnen, je
nachdem, ob Sie Seitentypen entwickeln, den Dienst betreiben oder beides.

## Was Exponential React ist

Exponential React ist das Design `media` der Erweiterung `sevenx_themes_media`, dargestellt mit React. Es kommt als
Erweiterung `sevenx_themes_react` (Composer `se7enxweb/sevenx-themes-react`, Version 0.0.1.5) und bringt mit:

- das Design **`react_media`**, das in der Designliste eines Siteaccess vor `media` steht;
- einen kleinen **Node.js-Dienst für serverseitiges Rendern (SSR)** in `ssr/` (TypeScript, React 19, Vite), der
  vollständige HTML-Dokumente mit dem Markup und den Stylesheets von media erzeugt;
- die Konsolenbefehle **`exp:react:parity`** (eine Seite mit ihrem PHP-Gegenstück vergleichen) und
  **`exp:react:config`** (die Site-Einstellungen des Dienstes schreiben);
- den Upgrade-Schritt **`expReactUpgradeStepSsrBundle`**, der nach einem Update den vorgebauten Dienst bereitstellt.

Das Site-Paket **`sevenx_multisite_react`** installiert eine vollständige media-Multisite mit aktiver Erweiterung und
dem Design `react_media` auf dem öffentlichen Siteaccess.

## Die drei Zusagen

| Zusage | Wie sie eingehalten wird |
|---|---|
| Dieselbe Site | eine Komponente je media-Template, die Klassennamen und das Markup von media, die Stylesheets von media unverändert; das Paritäts-Gate vergleicht DOM, Kopfbereich und Bildschirmfotos |
| Daten nur aus dem API-Vertrag | jede Seite wird über die GraphQL-API von Exponential gelesen (`@exponentialcms/client`, `@exponentialcms/layouts`); `view.resolve`, `search.page` und `accountForms` liefern, was sonst ein Template berechnen würde |
| Immer eine Seite | eine Seite, die der Dienst nicht darstellt, lehnt er ab, und das Frontend liefert die PHP-media-Seite derselben Adresse; ist Node gestoppt, antwortet PHP für jede Seite |

## Eine Anfrage in einem Absatz

Das Frontend (Plesks nginx über vcc, das node-Modul von Velocity oder ein einfaches nginx) schickt `GET`- und
`HEAD`-Anfragen unterhalb des Siteaccess-Präfixes an den SSR-Dienst auf `127.0.0.1:7390`. Der Dienst antwortet aus
seinem Seitencache oder stellt die Seite aus API-Antworten dar. Eine Seite, die er nicht wie media zeichnen kann,
beantwortet er mit `501` und `X-Exp-SSR: pass`, und das Frontend liefert PHP. Jede Antwort sagt, wer sie erzeugt hat:
`X-Exp-Render: react-ssr` oder `X-Exp-Render: php-fallback`.

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp'
# X-Exp-Render: react-ssr
# X-Exp-SSR-Cache: HIT
```

## Was React heute darstellt

Einzeln eingeschaltet in `ssr/site.config.json`: die Startseite, Landing- und Themenseiten, Artikel, Blogbeiträge,
Nachrichten, Kategorien, Rezepte, Galerien, Kontaktformulare, die Sitemap, die Suchseite, der Warenkorb, die Seite
"Passwort vergessen", die Anmelde-, Profil- und Registrierungsseiten für eine Sitzung und die 404-Seiten von media.
Jede andere Seite kommt unter derselben Adresse von PHP media, daher ist eine teilweise portierte Site immer
vollständig.

## Wo Sie weiterlesen

| Sie möchten | Beginnen Sie mit |
|---|---|
| die beweglichen Teile verstehen | [Die Bestandteile](architektur-bestandteile.md), [Anfrageablauf](anfrageablauf.md) |
| einen Seitentyp oder Block portieren | [Portieren: Überblick](portieren-ueberblick.md), [Einen Block portieren](block-portieren.md) |
| eine Portierung belegen | [Das Paritäts-Gate](paritaets-gate.md) |
| installieren, bauen und ausliefern | [Den SSR-Dienst bauen](ssr-dienst-bauen.md), [Betrieb mit vcc](betrieb-mit-vcc.md) |
| eine Installation aktualisieren | [Upgrade mit xne](xne-upgrade.md) |
| es schnell und aktuell halten | [Der Seitencache](seitencache.md), [Leeren mit Webhooks](leeren-und-webhooks.md) |
| herausfinden, warum PHP antwortete | [Warum antwortete PHP?](warum-php-antwortete.md) |
| eine Einstellung nachschlagen | [Umgebungsvariablen](referenz-umgebungsvariablen.md), [Schlüssel von site.config.json](referenz-site-config.md) |

Die Hilfe für Redakteure und Administratoren der React-Site ist ein eigener Seitensatz im Hilfezentrum.

## Voraussetzungen in Kürze

- Exponential 6.0.15 mit `sevenx_themes_media` und `sevenx_themes_react`.
- Die GraphQL-API für den Siteaccess eingeschaltet und die Funktionsbereiche `view` und `search` in seiner `rest.ini`.
- Node.js 22 oder 24 auf jedem Webknoten. Der gebaute Dienst braucht keine `node_modules`.

Einzelheiten: [Versionen und Voraussetzungen](versionen-und-voraussetzungen.md).

## Siehe auch

- [Glossar](glossar.md)
- [Headless Exponential: hier beginnen](../README.md)
- [Ansicht auflösen](../ansicht-aufloesen.md)
- [Exponential Layouts über die API](layouts-api.md)

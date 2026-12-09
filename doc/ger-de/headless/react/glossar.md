# Glossar
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Begriffe dieser Seiten mit dem Bezeichner, den Sie im Code oder in der Konfiguration finden. Die Begriffe sind
alphabetisch geordnet.

| Begriff | Bedeutung |
|---|---|
| **`accountForms`** | das GraphQL-Feld des Sitzungsendpunkts, das das Anmeldeformular, das Profil und den Registrierungsentwurf der eigenen Sitzung des Besuchers liefert (`expGraphQLAccountFormsExtension`). |
| **Ablehnung** | die Antwort des Dienstes für eine Seite, die er nicht darstellt: Status `501` (oder `503` bei einem Fehler), `X-Exp-SSR: pass`, `X-Accel-Redirect: @exp_ssr_php` und der Grund in `X-Exp-SSR-Reason`. |
| **API-Antwortcache** | der Cache des SSR-Dienstes für GraphQL-Antworten, im Prozess oder in Valkey (`EXP_SSR_VALKEY_URL`); Schlüssel aus Abfrage, Variablen und Siteaccess, geleert über Cache-Tags. Siehe [Der API-Antwortcache](api-antwortcache.md). |
| **Aufwärmen** | der Durchlauf im Hintergrund, der die Startseite und jede verlinkte Adresse darstellt, beim Start und alle 30 Minuten. |
| **Cache-Tag** | eine Markierung, die die API jeder Antwort mitgibt (`X-Exponential-Cache-Tags`), etwa `c312` für das Inhaltsobjekt 312; `ez-all` steht für alles. Leerungen nennen Tags. |
| **Designkette** | die Liste aus `SiteDesign` und `AdditionalSiteDesignList[]`; zuerst `react_media`, dann `media, ezwebin, standard, base`. |
| **`enabledModules`** | die Liste in `site.config.json` der Modulseiten und Knotenansichten, die React darstellt (`content/search`, `shop/cart`, `user/login` ...). |
| **`enabledTypes`** | die Liste in `site.config.json` der Inhaltsklassen, die React darstellt; eine fehlende Klasse geht an PHP. |
| **Frontend** | was die Anfrage des Besuchers annimmt und weiterleitet: Plesks nginx, eingerichtet von vcc, Velocity mit seinem node-Modul oder ein einfaches nginx. |
| **`holdAliases`** | Adressen in `site.config.json`, die bei PHP bleiben, jeweils mit einem Grund. |
| **Hydration** | das React im Browser übernimmt das HTML des Servers (`hydrateRoot` in `ssr/src/client.tsx`), damit Menüs, Farbmodus und Slider funktionieren. |
| **`kernelError`** | die Zahl, die `view.resolve` für eine Adresse ohne Inhalt liefert: 1 Zugriff verweigert, 3 nicht verfügbar, 20 Modul nicht gefunden. React zeichnet die Fehlerseite von media für 3 und 20. |
| **media** | das PHP-Design von `sevenx_themes_media`, die Referenz, mit der jede React-Seite verglichen wird. |
| **Öffentlicher Leseschlüssel** | ein API-Schlüssel, der nur lesen darf, in benannten Siteaccesses (`exp:graphql:public-key`); gibt dem Dienst ein eigenes Ratenlimit (`EXP_SSR_API_KEY`). |
| **Parität** | der Nachweis, dass eine React-Seite ihrem PHP-Gegenstück entspricht: normalisiertes DOM, Kopfbereich, Bildschirmfotos, ohne JavaScript, Hydration. |
| **PHP-Rückfall** | die PHP-media-Seite, die für eine abgelehnte Anfrage geliefert wird; markiert mit `X-Exp-Render: php-fallback`. |
| **Präfix** | das URI-Präfix des Siteaccess, das der Dienst bedient (`EXP_SSR_PATH_PREFIX`, etwa `/react`); leer, wenn der ganze Host React ist. |
| **`react_media`** | das Design von `sevenx_themes_react`; absichtlich leer, damit jede Datei auf media durchfällt. |
| **Renderzeit-Grenze** | die längste Zeit, die ein Besucher auf eine Darstellung ohne Kopie im Cache wartet: `EXP_SSR_RENDER_WAIT_MS` (3500 ms), danach antwortet PHP, während die Darstellung für den nächsten Besucher fertig wird. |
| **`search.page`** | die Operation des Bereichs search (GraphQL `searchPage`), die die Suchseite der Site so liefert, wie das Template von media sie sieht. |
| **Seitencache** | der Cache des Dienstes für fertige Dokumente (`pageCache` in `ssr/src/server.ts`), 60 s frisch und danach veraltet ausgeliefert, während eine Darstellung ihn erneuert. |
| **Site-Konfiguration** | `ssr/site.config.json`, geschrieben von `exp:react:config`, neu gelesen, sobald sich die Datei ändert. |
| **Sitzungsendpunkt** | `<prefix>/graphql/query`: GraphQL mit dem eigenen Sitzungscookie des Besuchers, für Seiten, die für eine Sitzung gezeichnet werden. |
| **SSR-Dienst** | der Node.js-Prozess (`ssr/dist/server.js`), standardmäßig auf `127.0.0.1:7390`. |
| **STALE / HIT / MISS** | der Wert von `X-Exp-SSR-Cache`: eine alte Kopie, die ausgeliefert wird, während sie neu entsteht, eine frische Kopie oder jetzt dargestellt. |
| **`view.resolve`** | die Operation des Bereichs view (GraphQL `viewResolve`), die sagt, was das Design der Site mit einer Adresse tut. |
| **`X-Exp-Self`** | die Eigenanfrage-Signatur des Request Shield auf jedem serverseitigen Aufruf des Dienstes. |
| **`X-Exp-SSR: off`** | ein Anfrage-Header, der die PHP-Seite einer React-Adresse anfordert; genutzt vom Paritätsvergleich und vom Dienst selbst. |

## Namen, die man leicht verwechselt

- `sevenx_themes_react` ist das Verzeichnis und der ezinfo-Name der Erweiterung; `se7enxweb/sevenx-themes-react`
  ist ihr Composer-Paket; `react_media` ist das Design, das sie bereitstellt.
- `react` ist der Name des Test-Siteaccess, den die Einstellungen der Erweiterung beschreiben
  (`settings/siteaccess/react/`); das Site-Paket `sevenx_multisite_react` setzt `react_media` stattdessen auf den
  normalen öffentlichen Siteaccess `site`.
- `exp-react-ssr@<user>` ist die systemd-Unit der mitgelieferten Vorlage, `vcc-node@<site>` die Unit, die vcc
  schreibt; beide starten dasselbe `ssr/dist/server.js`.

## Siehe auch

- [Überblick](ueberblick.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
- [Exponential-Glossar](../../glossar.md)

# GraphQL und die Funktionsbereiche einschalten (rest.ini EnabledSetList)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst braucht die GraphQL-API im React-Siteaccess und zwei Funktionsbereiche des API-Vertrags für seine
Fehler- und Suchseiten. In Exponential ist all das standardmäßig aus, und jeder Schalter gilt je Siteaccess. Diese
Seite listet jeden Schalter, den Befehl, der ihn setzt, und wie Sie prüfen, dass er wirkt.

## 1. Die GraphQL-API

```bash
./console exp:graphql:enable --siteaccess=react            # Probelauf: zeigt, was sich ändern würde
./console exp:graphql:enable --siteaccess=react --apply    # schreibt es
```

Der Befehl setzt `graphql.ini [GraphQLSettings] Enabled=enabled` und nimmt den Siteaccess in `SiteAccessList[]` auf.
Nützliche Optionen desselben Befehls:

| Option | Bedeutung |
|---|---|
| `--siteaccess=` | die Siteaccesses, in denen sie antwortet, durch Kommas getrennt (Vorgabe: jeder Siteaccess) |
| `--origin=` | ein Frontend, das sie aus dem Browser aufrufen darf (CORS) |
| `--key-for=<Login> --key-public` | ein öffentlicher Leseschlüssel, den ein Frontend mitliefern darf (nur `graphql:read`, die Siteaccesses aus `--siteaccess`, ein Besitzer, der nur liest) |
| `--layout-editor` | der Layout-Editor: `layoutDraft`, `layoutPreview`, seine Mutationen, das Ereignis `layout.publish` |
| `--draft-editing` | `updateDraft` und `discardDraft` |

Die Inhalts-REST-API folgt: `rest.ini [ContentApiSettings] Enabled=graphql` (die Vorgabe) bedeutet „an, wo GraphQL an
ist“.

## 2. Die Funktionsbereiche

```ini
# settings/siteaccess/react/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view       # view.resolve: React zeichnet die 404-Seiten von media (von sevenx_themes_react mitgeliefert)
EnabledSetList[]=search     # search.page: React zeichnet die Suchseite
```

`sevenx_themes_react` liefert die erste Zeile in seiner eigenen `settings/siteaccess/react/rest.ini.append.php` mit:

```ini
# react_media asks view.resolve why an address has no content, to draw media's error page for it with
# its status (the 404 of an address that matches nothing). Without the set the page comes from PHP media.
[ApiOperationSettings]
EnabledSetList[]=view
```

Tragen Sie `search` in den eigenen Einstellungen des Siteaccess ein, wenn Sie die Suchseite einschalten
(`enabledModules` `content/search` in `site.config.json`). Jeder Bereich ist optional: Ohne ihn zeichnet PHP media die
betreffende Seite.

## 3. Der Sitzungsendpunkt für die Benutzerseiten

Die Anmeldeseite liest `accountForms` als der Besucher von `<prefix>/graphql/query`. Ein nicht angemeldeter Besucher
nutzt die Rolle Anonymous, die dafür die Richtlinie **`graphql/query`** braucht, begrenzt auf den React-Siteaccess.
Legen Sie sie in der Administration an (Rollen, Anonymous, Neue Richtlinie, Modul `graphql`, Funktion `query`,
Begrenzung SiteAccess). Die Richtlinien `user/login` und `oauth/authorize` der Rolle Anonymous müssen den
React-Siteaccess ebenfalls listen, wie bei jedem öffentlichen Siteaccess.

## 4. Die Caches leeren

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=graphql --allow-root-user
```

Auf einem Webserver, der PHP-Worker hält (PHP-FPM, Velocity), laden Sie diese danach neu (`exp:velocity deploy`
erledigt beides; siehe [exp:velocity deploy](velocity-deploy.md)).

## 5. Prüfen

```bash
# GraphQL antwortet im Siteaccess
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ siteaccess { name languages } }"}'
# die eingeschalteten Bereiche
curl -s -H 'X-Siteaccess: react' https://www.example.com/api/content/v1/operations | head -c 600
# view.resolve
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
```

| Antwort | Bedeutung |
|---|---|
| `{"errors":[{"message":"The GraphQL API is switched off in this siteaccess." ... "code":"DISABLED"}]}`, 404 | Schritt 1 fehlt für diesen Siteaccess |
| 404 `not_found` von `/view/resolve` | der Bereich `view` ist in diesem Siteaccess aus |
| `kernelError` fehlt in der Antwort | ein Kernel von vor PR 482: aktualisieren Sie den Kernel |

## Was jeder Schalter React gibt

| Schalter | Seiten, die React damit zeichnet | Ohne ihn |
|---|---|---|
| GraphQL an | jede Inhaltsseite | jede Seite von PHP (Ablehnung `error`) |
| `view` | die 404-Seiten (Kernel-Fehler 20 und 3) | 404-Seiten von PHP |
| `search` | `content/search` mit seinen View-Parametern | Suche von PHP |
| Anonymous `graphql/query` | `user/login` | Anmeldeseite von PHP |

## Siehe auch

- [Die Inhalts-API, die der SSR-Dienst nutzt](api-ueberblick.md)
- [view.resolve im SSR-Dienst](ansicht-aufloesen-in-react.md)
- [search.page](suchseite-operation.md)
- [accountForms](kontoformulare.md)
- [Funktionsbereiche](../funktionsbereiche.md)
- [Betrieb: die API einschalten](../betrieb.md)

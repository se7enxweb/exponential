# Die Schalter: enabledTypes, enabledModules, holdAliases

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

React übernimmt eine Site Seitentyp für Seitentyp. Drei Schlüssel in `ssr/site.config.json` legen fest, welche
Seiten der SSR-Dienst rendert und welche er an PHP media übergibt: `enabledTypes` (Inhaltsklassen),
`enabledModules` (Modulseiten und Knotenansichten) und `holdAliases` (einzelne Adressen). Der Dienst liest die Datei
neu, sobald sie sich ändert; ein Schalter wirkt also ohne Neustart, und für alles Abgeschaltete steht die PHP-Seite
von media bereit.

## enabledTypes: Inhaltsklassen

```json
"enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe",
                 "ng_landing_page", "ng_topic", "ng_person", "ng_news", "ng_gallery", "ng_contact_form"]
```

- Eine Liste von Klassenbezeichnern. Eine Seite, deren Knoten zu einer Klasse außerhalb der Liste gehört, wird mit
  `X-Exp-SSR-Reason: switched off: <class>` abgelehnt.
- Ohne den Schlüssel wird jede Klasse gerendert, für die der Dienst eine Komponente hat.
- Eine Klasse in der Liste ohne Komponente wird weiterhin abgelehnt (`not ported: <class>`).

## enabledModules: Modulseiten und Knotenansichten

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"]
```

Die Namen, die der Dienst kennt (`MODULE_PAGES` und die Knotenansichten in `ssr/src/lib.ts`):

| Name | Seite |
|---|---|
| `content/view/sitemap`, `content/view/tagcloud` | Sitemap und Tag-Wolke eines Knotens (`content/view/<view>/<node id>`) |
| `content/search` | die Suchseite mit ihren View-Parametern |
| `user/forgotpassword` | das leere Formular "Passwort vergessen" |
| `user/login`, `user/edit`, `user/register` | für eine Sitzung gezeichnet, aus dem Sitzungsendpunkt |
| `shop/basket`, `shop/cart` | der Warenkorb unter dem View-Namen aus `shop.ini [BasketSettings] BasketViewName` |
| `shop/wishlist` | die Wunschliste eines angemeldeten Benutzers |

Eine Modulseite, die nicht in der Liste steht, geht sofort an PHP (`module switched off`). Diese Prüfung läuft vor
dem Seitencache; das Abschalten eines Moduls wirkt daher schon bei der nächsten Anfrage, auch wenn eine React-Kopie im
Cache liegt.

## holdAliases: einzelne Adressen

```json
"holdAliases": {
  "video": "its manual collection still shows more items than media after PR 473"
}
```

Der Schlüssel ist der URL-Alias im Siteaccess (ohne Präfix), der Wert der Grund. Die Adresse wird mit
`held back: <reason>` abgelehnt. So halten Sie einen bekannten Unterschied von den Besuchern fern, bis die Korrektur
da ist, ohne gleich eine ganze Klasse abzuschalten.

## Wie ein Schalter zwischengespeicherte Seiten erreicht

| Änderung | Wann sie wirkt |
|---|---|
| Ein Modul oder eine Knotenansicht aus `enabledModules` entfernt | bei der nächsten Anfrage |
| Eine Klasse aus `enabledTypes` entfernt, eine Adresse in `holdAliases` aufgenommen | beim nächsten Rendern dieser Seite; für sofort leeren |
| Eine Klasse oder ein Modul hinzugefügt | beim nächsten Rendern (auch eine Ablehnung wird als Entscheidung zwischengespeichert) |

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'    # alles, das Aufwärmen rendert neu
```

## Schalter sicher ändern

1. Bearbeiten Sie die Datei (oder die von `EXP_SSR_SITE_CONFIG` genannte) und prüfen Sie, dass sie gültiges JSON ist.
2. Leeren Sie den Cache und fragen Sie den Dienst direkt nach einer Seite der Klasse:
   `curl -sI http://127.0.0.1:7390/react/<adresse> | grep -i '^x-exp'`.
3. Vergleichen Sie die Seite mit PHP media ([das Paritäts-Gate](paritaets-gate.md)), bevor Sie den Schalter
   eingeschaltet lassen.

`exp:react:config` behält alle drei Schlüssel, wenn es die Datei neu schreibt. Bei mehreren Webknoten liest der Dienst
jedes Knotens seine eigene Kopie: Ändern Sie sie gemeinsam.

## Siehe auch

- [site.config.json und exp:react:config](site-konfiguration.md)
- [Zurücknehmen](zuruecknehmen.md)
- [Referenz: Schlüssel von site.config.json](referenz-site-config.md)
- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
- [Modulseiten und Knotenansichten](modulseiten.md)

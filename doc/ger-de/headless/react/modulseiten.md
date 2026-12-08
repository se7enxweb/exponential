# Modulseiten und Knotenansichten (enabledModules)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Seite eines Moduls (`user/forgotpassword`, `content/search`, der Warenkorb ...) hat keinen eigenen Inhaltsknoten,
deshalb kann `loadPage()` sie nicht darstellen. `react_media` führt die wenigen Modulseiten und Knotenansichten, die
es darstellt, mit ihrer genauen Adresse auf, und jede wird in `ssr/site.config.json`, `enabledModules`, mit Namen
eingeschaltet, sobald sie die Parität besteht.

## Die Liste: MODULE_PAGES

In `ssr/src/lib.ts`:

| Adresse im Siteaccess | Art | Komponente | Darstellung |
|---|---|---|---|
| `user/forgotpassword` | `forgotpassword` | `module/ForgotPassword.tsx` | zwischengespeichert wie jede Seite |
| `user/login` | `login` | `module/Login.tsx` | für eine Sitzung |
| `user/edit` | `profile` | `module/Profile.tsx` | für eine Sitzung |
| `user/register` | `register` | `module/Register.tsx` | für eine Sitzung |
| `shop/basket`, `shop/cart` | `basket` | `module/Basket.tsx` | ohne Sitzungs-Cookie: der leere Warenkorb von media, zwischengespeichert; mit einem: für diese Sitzung |
| `shop/wishlist` | `wishlist` | `module/Wishlist.tsx` | für eine angemeldete Sitzung |
| `content/search` | `search` | `module/Search.tsx` | eigener Cache, mit View-Parametern ([Die Suchseite](suchseite.md)) |

Der Warenkorb wird unter dem View-Namen aus `shop.ini [BasketSettings] BasketViewName` ausgeliefert, den
`exp:react:config` als `basketViewName` in `site.config.json` schreibt; der Warenkorb-Link im Kopf folgt ihm.

## Knotenansichten

Zwei Ansichten eines Knotens werden ohne Layout dargestellt, erkannt von `nodeViewRoute()`:

| Adresse | Schalter | Komponente | Template von media |
|---|---|---|---|
| `content/view/sitemap/<node id>` | `content/view/sitemap` | `module/Sitemap.tsx` | `node/view/sitemap.tpl` |
| `content/view/tagcloud/<node id>` | `content/view/tagcloud` | `module/TagCloud.tsx` | `node/view/tagcloud.tpl` |

Die weiteren Seiten der Sitemap tragen `(offset)` und bleiben bei PHP. Die Tag-Wolke braucht das Kernel-Feld
`tagCloud`.

## Einschalten

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"]
```

Das ist die Liste, mit der eine Live-Site heute läuft. `moduleSwitchedOff()` läuft vor dem Seitencache; eine
Modulseite, die nicht in der Liste steht, geht deshalb sofort an PHP (`module switched off`), auch wenn noch eine
React-Kopie im Cache liegt. Die Datei wird bei Änderungen neu gelesen; kein Neustart nötig.

## Wie eine Modulseite dargestellt wird

`loadModulePage()` liest nur, was die Seite umgibt: die Menüs, die Footer-Links und die Site-Informationen, mit der
Rahmenabfrage. `Document` stellt das Pagelayout von media um `ModuleBody` dar, das die Komponente nach
`page.module.kind` wählt. Der Kopfbereich ist der von media für eine Seite ohne Knoten: der Site-Name im Titel, die
Startseite der Site als kanonische Adresse, kein Bild-Preload.

## Die Sitzungsregel

Eine Modulseite mit Formular braucht das Formular-Token der Sitzung, wenn der Besucher eine Sitzung hat. In
`server.ts`:

- `hasSession()` (ein Cookie `eZSESSID...` oder `is_logged_in`) und eine Modulroute: PHP antwortet
  (`session form`), damit das Formular das Token trägt, das ezformtoken schreibt;
- die Arten in `SESSION_KINDS` (`login`, `profile`, `register`, `basket`, `wishlist`) werden stattdessen für diese
  Anfrage mit dem eigenen Cookie des Besuchers dargestellt ([Seiten für eine Sitzung](sitzungsseiten.md)).

## Eine Modulseite ergänzen

1. Übernehmen Sie das Markup des Templates von media in eine Komponente; dieselbe Action, Methode und dieselben Feld-
   und Button-Namen.
2. Ergänzen Sie die Adresse in `MODULE_PAGES` und die Art in `ModuleKind` in `types.ts`; stellen Sie sie in
   `ModuleBody` dar.
3. Bauen Sie, vergleichen Sie die Seite mit und ohne Sitzungs-Cookie und tragen Sie sie dann in `enabledModules` ein.

Auf diese Weise werden nur Seiten dargestellt, die nichts aus einer Sitzung brauchen oder deren Sitzungsdaten die
API über den Sitzungsendpunkt liefert. Alles andere stellt PHP media dar, wie immer.

## Siehe auch

- [Seiten für eine Sitzung](sitzungsseiten.md)
- [Die Suchseite in React](suchseite.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Von den Templates von media zu React-Komponenten](template-zu-komponente.md)

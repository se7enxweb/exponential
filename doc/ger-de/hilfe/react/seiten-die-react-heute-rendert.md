---
title: Seiten, die React heute rendert
audience: website-creator, admin, editor
category: website-creation
order: 20
summary: Die Seitentypen, Modulseiten und Knotenansichten, die das React-Design ab sevenx_themes_react 0.0.1.6 rendern kann, welche davon die mitgelieferte site.config.json einschaltet und was beim PHP-Media-Design bleibt.
keywords: Seitentypen, Inhaltsklassen, ng_frontpage, ng_landing_page, ng_topic, ng_article, ng_blog_post, ng_news, ng_category, ng_recipe, ng_gallery, ng_contact_form, ng_person, Sitemap, Tag-Wolke, Suche, Warenkorb, Passwort vergessen, enabledTypes, enabledModules, Abdeckung
type: help
---
# Seiten, die React heute rendert

Stand `sevenx_themes_react` 0.0.1.6: Kontaktformular, Session-Warenkorb, Suchseite, 404-Seite und die Showcase-Tour
kamen mit dieser Version (0.0.1.5 und früher rendern die übrigen Seiten). React rendert eine Seite nur, wenn sie auch
in `ssr/site.config.json` **eingeschaltet** ist (siehe [Seitentypen ein- und ausschalten](seitentypen-ein-und-ausschalten.md)
und [Modulseiten](modulseiten-ein-und-ausschalten.md)); alles andere liefert PHP-media.

## Inhaltsseiten (nach Klasse)

| Seite | Klasse | In der mitgelieferten Datei eingeschaltet |
|---|---|---|
| Startseite | `ng_frontpage` | ja |
| Landingpages | `ng_landing_page` | ja |
| Themenseiten | `ng_topic` | ja |
| Artikel | `ng_article` | ja |
| Blogbeiträge (mit Teilen-Schaltflächen) | `ng_blog_post` | ja |
| Nachrichten | `ng_news` | ja |
| Kategorien (erste Seite der Liste) | `ng_category` | ja |
| Rezepte | `ng_recipe` | ja |
| Galerien | `ng_gallery` | ja |
| Kontaktformulare | `ng_contact_form` | ja |
| Autorenseiten: Weiterleitung zur Startseite der Site, wie bei media | `ng_person` | ja |
| Die Showcase-Tour (`exponential-live`): eine Landingpage mit eigener Vollansicht, wie bei media | `ng_landing_page` | ja |

Start-, Landing- und Themenseiten werden über ihr Layout gezeichnet: React rendert sie nur, wenn es jeden Block des
Layouts kennt ([Blöcke, die React rendert](bloecke-die-react-rendert.md)).

## Modulseiten und Knotenansichten

| Adresse | Schalter in `enabledModules` | Mitgeliefert |
|---|---|---|
| `content/view/sitemap/<Knoten-ID>` | `content/view/sitemap` | an |
| `user/forgotpassword` | `user/forgotpassword` | an |
| `shop/cart` (oder `shop/basket`, nach `basketViewName`) | `shop/cart` / `shop/basket` | `shop/cart` an |
| `content/search` | `content/search` | an |
| `content/view/tagcloud/<Knoten-ID>` | `content/view/tagcloud` | aus |
| `user/login`, `user/register`, `user/edit` | dieselben Namen | aus |
| `shop/wishlist` | `shop/wishlist` | aus |

Auch die 404-Seite einer Adresse, die zu nichts passt, zeichnet React so, wie media sie zeichnet
([Die 404- und Fehlerseiten](die-404-und-fehlerseiten.md)).

## Immer PHP

- Jedes `POST`: Formularsendungen, Anmeldung, die Schaltflächen des Warenkorbs, Bestell- und Zahlungsschritte.
- RSS-Feeds, XML-Sitemaps, `robots.txt` und Downloads.
- Seiten mit Ansichtsparametern wie `/(offset)/12` und Adressen mit Query-Zeichenkette (außer der Suchseite).
- Die Administration (admin, admin4l) und der Editor-Siteaccess.
- Videoseiten: Die mitgelieferte Datei hält die Adresse `video` zurück (`holdAliases`), bis ein Unterschied zu media
  behoben ist.

## Selbst prüfen

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-render'
```

## Verwandte Seiten

- [Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
- [Die Datei site.config.json](die-datei-site-config-json.md)

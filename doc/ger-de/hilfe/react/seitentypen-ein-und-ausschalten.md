---
title: Seitentypen ein- und ausschalten
audience: website-creator, admin
category: website-creation
order: 51
summary: Mit enabledTypes in site.config.json wählen, welche Inhaltsklassen React rendert - die Klassen, die es rendern kann, die mitgelieferte Liste, wie Sie eine aus- oder einschalten, und wie die Änderung sofort sichtbar wird.
keywords: enabledTypes, Seitentypen, Inhaltsklassen, einschalten, ausschalten, ng_article, ng_gallery, ng_contact_form, site.config.json, switched off, leeren, Einführung, einzeln
type: help
---
# Seitentypen ein- und ausschalten

`enabledTypes` in `ssr/site.config.json` nennt die Inhaltsklassen, die React rendert. Eine Klasse, die nicht in der
Liste steht, geht an PHP-media (`X-Exp-SSR-Reason: switched off: <Klasse>`). Ohne den Schlüssel rendert React jede
Klasse, die es kann.

## Die Klassen, die React rendern kann

`ng_frontpage`, `ng_landing_page`, `ng_topic` (über ihr Layout), `ng_article`, `ng_blog_post`, `ng_news`,
`ng_category`, `ng_recipe`, `ng_gallery`, `ng_contact_form` und `ng_person` (eine Weiterleitung zur Wurzel der Site,
wie bei media). Alle stehen in der mitgelieferten Datei von 0.0.1.6.

## Eine Klasse ausschalten

1. Entfernen Sie sie aus `enabledTypes`:

   ```json
   "enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe",
                    "ng_landing_page", "ng_topic", "ng_person", "ng_news", "ng_contact_form"]
   ```

2. Speichern Sie. Der Dienst liest die Datei selbst neu.
3. Seiten dieser Klasse, die schon als React-Seite im Cache liegen, werden ausgeliefert, bis sie neu gerendert sind.
   Um sie sofort umzuschalten, leeren Sie auf dem Server alles:

   ```bash
   curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
   ```

## Eine Klasse einschalten

Fügen Sie sie der Liste hinzu und speichern Sie. Vergleichen Sie vorher einige Seiten der Klasse:

```bash
./console exp:react:parity --url=https://www.example.com/react/<eine Adresse dieser Klasse>
```

## Ein guter Weg zur Einführung

Beginnen Sie mit der Startseite und den Artikeln, vergleichen Sie, und fügen Sie eine Klasse nach der anderen hinzu.
Weicht eine einzelne Seite einer Klasse ab, halten Sie diese Seite zurück
([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)), statt die ganze Klasse auszuschalten.

## Verwandte Seiten

- [Die Datei site.config.json](die-datei-site-config-json.md)
- [Seiten, die React heute rendert](seiten-die-react-heute-rendert.md)

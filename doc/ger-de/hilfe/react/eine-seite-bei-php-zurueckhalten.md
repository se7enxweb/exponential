---
title: Eine Seite bei PHP zurückhalten
audience: website-creator, admin
category: website-creation
order: 53
summary: Einzelne Adressen mit holdAliases in site.config.json beim PHP-Media-Design halten - jede mit Grund, warum das besser ist, als eine ganze Klasse auszuschalten, und wie Sie die Seite wieder freigeben.
keywords: holdAliases, zurückhalten, held back, Adresse, URL-Alias, Grund, Ausnahme, Abweichung, Parität, video, freigeben, site.config.json
type: help
---
# Eine Seite bei PHP zurückhalten

Weicht eine Seite in React ab (zum Beispiel zeigt ein Block mehr Einträge als in media), während der Rest ihrer
Klasse stimmt, halten Sie nur diese Adresse mit **`holdAliases`** bei PHP:

```json
"holdAliases": {
  "video": "its manual collection still shows more items than media",
  "news/an-example-page": "the reason, in plain words"
}
```

- Der Schlüssel ist der URL-Alias **ohne** das Präfix des Siteaccess und ohne führenden Schrägstrich (`video`, nicht
  `/react/video`).
- Der Wert ist der Grund, in einfachen Worten. Er erscheint in `X-Exp-SSR-Reason: held back: <Grund>` und erinnert
  die nächste Person daran, warum die Seite zurückgehalten wird.
- Die mitgelieferte Datei hält `video` zurück.

## Schritte

1. Tragen Sie Adresse und Grund ein und speichern Sie (kein Neustart nötig).
2. Lag die Seite schon als React-Seite im Cache? Leeren Sie sie, damit die Änderung sofort wirkt:
   [Von Hand leeren](von-hand-leeren.md).
3. Prüfen Sie: `curl -sI https://www.example.com/react/video | grep -i '^x-exp-render'` zeigt `php-fallback`.

## Wieder freigeben

Ist der Unterschied behoben (ein neues Release der Erweiterung, eine Korrektur im Kernel), entfernen Sie den Eintrag,
leeren den Cache und vergleichen:

```bash
./console exp:react:parity --url=https://www.example.com/react/video
```

## Verwandte Seiten

- [Seitentypen ein- und ausschalten](seitentypen-ein-und-ausschalten.md)
- [React und media vergleichen](react-und-media-vergleichen.md)

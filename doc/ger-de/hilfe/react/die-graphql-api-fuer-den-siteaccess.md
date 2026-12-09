---
title: Die GraphQL-API für den React-Siteaccess
audience: admin, website-creator
category: hosting
order: 84
summary: Der SSR-Dienst liest jede Seite über die GraphQL-API des Siteaccess, den er rendert - einschalten mit exp:graphql:enable, was das Seitenpaket schreibt, das Set search für die Suchseite, und wie Sie prüfen, dass die API antwortet.
keywords: GraphQL, API, exp:graphql:enable, graphql.ini, GraphQLSettings, Enabled, SiteAccessList, Siteaccess, rest.ini, ApiOperationSettings, EnabledSetList, Set search, View Resolve, API-Vertrag, X-Siteaccess
type: help
---
# Die GraphQL-API für den React-Siteaccess

Der Dienst liest Seiten nur über den öffentlichen API-Vertrag des Kernels, per GraphQL, in dem Siteaccess, den er
rendert. Die API muss dort eingeschaltet sein.

## Einschalten

```bash
./console exp:graphql:enable --siteaccess=react            # Probelauf
./console exp:graphql:enable --siteaccess=react --apply
```

Das Seitenpaket `sevenx_multisite_react` tut das bei der Installation für jeden Siteaccess auf `react_media`, indem
es `graphql.ini.append.php` mit `[GraphQLSettings] Enabled=enabled` in die Einstellungen des Siteaccess schreibt.
Leeren Sie nach jeder Änderung von Hand den INI-Cache (`--clear-tag=ini`).

## Die Suchseite

Die Suchseite von React braucht das Set `search` der API: Der Siteaccess nennt `search` in
`rest.ini [ApiOperationSettings] EnabledSetList[]`. Ohne es liefert PHP die Suchseite.

## Prüfen

Auf dem Server die Zustandsprüfung des Dienstes und eine Seite:

```bash
curl -s http://127.0.0.1:7390/_ssr/health
curl -sI http://127.0.0.1:7390/react/ | grep -i '^x-exp'
```

Eine Seite mit `X-Exp-SSR-Reason: error` und Protokollzeilen über GraphQL heißt meist, dass die API für den Siteaccess
aus ist oder der Shield die Anfragen des Dienstes ablehnt (prüfen Sie, ob der Benutzer der Site `self.key` lesen kann).

## Verwandte Seiten

- [Rechte und was React zeigt](rechte-und-was-react-zeigt.md)
- [Der Request Shield und React](der-request-shield-und-react.md)

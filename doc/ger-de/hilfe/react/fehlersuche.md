---
title: Fehlersuche auf einer React-Site
audience: admin, website-creator, editor, hosting
category: support
order: 90
summary: Symptome auf einer React-Site mit Ursache und Lösung - php-fallback überall oder auf einer Seite, 429 „One moment, please“, eine veraltete Seite, eine Seite, die bei jedem Neuladen wechselt, Direktbearbeitung, die nicht speichert, ein langsamer erster Besuch, ein fehlender Menüeintrag, ein Dienst, der nicht startet.
keywords: Fehlersuche, Probleme, php-fallback, 429, One moment, please, veraltete Seite, alte Seite, Service Worker, Direktbearbeitung, 405, langsam, Menü fehlt, Dienst läuft nicht, health, render-failed, Symptome
type: help
---
# Fehlersuche auf einer React-Site

| Symptom | Wahrscheinliche Ursache | Wo nachsehen |
|---|---|---|
| Jede Seite zeigt `php-fallback` | der Dienst läuft nicht, wird nicht angesprochen, oder die API ist für den Siteaccess aus | [Der Node.js-Dienst läuft nicht](der-node-dienst-laeuft-nicht.md) |
| Eine Seite zeigt `php-fallback` | Seitentyp, ein Block oder die Adresse gehört (noch) nicht React | [Eine Seite zeigt php-fallback](eine-seite-zeigt-php-fallback.md) |
| „One moment, please“ (Status 429) | die Browserprüfung des Request Shields: normal vor Anmeldung und Registrierung | [Die Browserprüfung](die-browserpruefung-einen-moment-bitte.md) |
| Eine veröffentlichte Änderung erscheint nicht | Webhook fehlt, Rendervorgänge scheitern, Browser-Cache oder Service Worker | [Eine Seite ist nach dem Veröffentlichen veraltet](veraltete-seite-nach-dem-veroeffentlichen.md) |
| Eine Seite sieht nach einer Auslieferung ein- oder zweimal alt aus, ohne `X-Exp-Render` im Browser | der Service Worker von media hat geantwortet | [Der Service Worker](der-service-worker.md) |
| Die Direktbearbeitung speichert nicht | der Shield lehnt das POST an die API ab, oder der Session fehlt das Formular-Token | [Direktbearbeitung speichert nicht](direktbearbeitung-speichert-nicht.md) |
| Der erste Besuch einer Seite ist langsam oder zeigt einmal `php-fallback` | noch keine gecachte Kopie: das Rendern dauerte länger als 3,5 s | [Zeitgrenzen beim Rendern](zeitgrenzen-beim-rendern.md) |
| Ein neuer Menüeintrag erscheint nicht | die Knoten-IDs der Menüs schreibt `exp:react:config` | [Menüs und Fußzeile](menues-und-fusszeile.md) |
| Eine Seite weicht von media ab | ein bekannter Unterschied oder ein Fehler | [React und media vergleichen](react-und-media-vergleichen.md), dann [zurückhalten](eine-seite-bei-php-zurueckhalten.md) |
| Das Menü der Seite reagiert nicht | das Browser-Bundle fehlt (`"client":false` in der Zustandsprüfung) | `ssr/dist` neu bauen oder neu installieren ([das vorgebaute Bundle](das-vorgebaute-ssr-bundle.md)) |
| Alle in einem Büro erhalten 429 | der Shield sieht für alle eine Adresse | [Fehlersuche im Request Shield](../request-shield/fehlersuche.md) |

## Die drei ersten Befehle

```bash
curl -sI https://www.example.com/react/<Adresse> | grep -i '^x-exp'     # wer geantwortet hat, aus welchem Cache
curl -s http://127.0.0.1:7390/_ssr/health                              # läuft der Dienst, was zählt er
curl -sI http://127.0.0.1:7390/react/<Adresse> | grep -i '^x-exp-ssr'  # warum der Dienst eine Seite ablehnt
```

## Verwandte Seiten

- [Zustandsprüfung und Protokolle](zustandspruefung-und-protokolle.md)
- [FAQ](faq.md)

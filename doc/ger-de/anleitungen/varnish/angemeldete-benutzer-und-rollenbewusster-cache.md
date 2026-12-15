---
title: Angemeldete Benutzer, Sitzungen und der rollenbewusste Cache hinter Varnish
audience: admin, hosting, developer
summary: Warum Varnish nie einen angemeldeten Besucher oder einen Besucher mit Sitzung bedient, woran die VCL sie erkennt (eZSESSID, PHPSESSID, is_logged_in), wie der rollenbewusste HTTP-Cache des Kernels Mitglieder trotzdem aus einer gespeicherten Seite pro Rolle bedient, Formular-Tokens, Warenkörbe und was mit persönlichen Daten in Seiten geschieht.
keywords: angemeldet, eingeloggt, is_logged_in, eZSESSID, PHPSESSID, Sitzungs-Cookie, SessionNameHandler, SessionNamePrefix, SessionNamePerSiteAccess, rollenbewusster Cache, Berechtigungskontext, Rollenkontext, privater Kontext, Scope=anonymous, Formular-Token, Warenkorb, Cache-Control private no-store, Vary Cookie, persönliche Daten, Cookies entfernen, signed in, logged in, session cookie, role-aware cache, permission context, form token, basket, personal data
type: guide
---
# Angemeldete Benutzer und der rollenbewusste Cache

[Varnish-Anleitung](README.md) · Zurück: [Leeren](leeren-tags-urls-und-bans.md) · Weiter: [Grace und veraltete Inhalte](grace-und-veraltete-inhalte.md)

## Inhalt

1. [Die Regel](#die-regel)
2. [Woran die VCL sie erkennt](#woran-die-vcl-sie-erkennt)
3. [Mitglieder bleiben schnell](#mitglieder-bleiben-schnell)
4. [Anonyme Besucher mit Sitzung](#anonyme-besucher-mit-sitzung)
5. [Seiten mit persönlichen Daten](#seiten-mit-persönlichen-daten)
6. [Prüfen](#prüfen)

## Die Regel

**Varnish bedient einen angemeldeten Besucher oder einen Besucher mit Sitzung nie aus seinem Speicher und speichert nie,
was für einen solchen gerendert wurde.** Es weiß nicht, wer der Besucher ist oder welche Rollen er hat; der Kernel weiß
es. Drei Dinge sorgen dafür, dass die Regel hält, sodass ein einzelner Fehler keine Seite preisgibt:

1. `vcl_recv` reicht jede Anfrage mit einem Sitzungs-Cookie oder einem nicht leeren Cookie `is_logged_in` durch.
2. Der Kernel beantwortet jeden Besucher mit Sitzung mit `Cache-Control: private, no-store` und ohne `ETag` oder
   `Last-Modified` (`ezpKernelWeb`, `ezpHttpCacheContract::personalAnswerHeaders()`).
3. `vcl_backend_response` speichert nie eine Antwort, die `private`, `no-store` oder `no-cache` ist oder ein Cookie setzt.

## Woran die VCL sie erkennt

```vcl
if (req.http.Cookie ~ "(^|;\s*)(eZSESSID[^=]*|PHPSESSID|is_logged_in)=[^;]") {
    return (pass);
}
```

| Cookie | Gesetzt von | Wann |
|---|---|---|
| `eZSESSID<digest>` | dem Kernel, `site.ini [Session] SessionNameHandler=custom` | `SessionNamePrefix` (`eZSESSID`) plus, mit `SessionNamePerSiteAccess=enabled`, ein Digest pro Siteaccess |
| `PHPSESSID` | PHP, `SessionNameHandler=default` (der ausgelieferte Wert) | PHPs `session.name`; ändern Sie die VCL, wenn Ihrer anders heißt |
| `is_logged_in` | dem Kernel (`ezpKernelWeb`), "for use by http cache solutions" | `true` für jeden angemeldeten Besucher; beim Abmelden entfernt |

Exponential startet eine Sitzung nur, wenn es eine braucht (Anmeldung, ein Warenkorb, ein Formular mit Token). Ein
gewöhnlicher anonymer Besucher trägt keines dieser Cookies, und die VCL entfernt jedes andere Cookie (Statistik,
Einwilligung), sodass sich alle anonymen Besucher eine Kopie jeder Seite teilen.

## Mitglieder bleiben schnell

Durchgereichte Anfragen erreichen den Kernel, und der rollenbewusste HTTP-Cache des Kernels (`httpcache.ini
Enabled=enabled`, `Scope=all`) beantwortet sie aus einer gespeicherten Seite, bevor der Kernel startet: Jedes Mitglied
mit denselben Rollen und Rolleneinschränkungen teilt sich eine Kopie; eine Richtlinie, die vom Benutzer abhängt
(`Owner`, `Group`, `User_Section`, `User_Subtree`), gibt diesem Benutzer eine private Kopie. Gemessen auf einer
Referenzinstallation: etwa 480 Antworten pro Sekunde für angemeldete Mitglieder aus dem Speicher unter Apache, gegenüber
4 für ein vollständiges Rendern ([Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)).

Die Aufteilung ist also: Varnish für anonyme Besucher und statische Dateien, der Speicher des Kernels für Mitglieder.

## Anonyme Besucher mit Sitzung

Ein Besucher, der etwas in den Warenkorb gelegt oder ein Formular mit Formular-Token geöffnet hat, hat eine Sitzung,
ohne angemeldet zu sein. Auch er wird durchgereicht, und der Kernel antwortet ihm `private`. Seine Seiten gehören ihm:
die Anzahl im Warenkorb, das Formular-Token. Der HTTP-Cache des Kernels setzt bei jedem Treffer das eigene
Formular-Token jedes Besuchers in eine gespeicherte Seite ein.

## Seiten mit persönlichen Daten

Varnish speichert nur anonyme Seiten, also erreicht der Name des Mitglieds in einer Kopfzeile es nie. Im Speicher des
Kernels teilen sich Mitglieder einer Rolle eine Seite: Eine Seite, die den eigenen Namen des Mitglieds ausgibt, gehört in
einen privaten Kontext, aus dem Cache heraus (`cache_ttl=0`), oder die ganze Website verwendet `Scope=anonymous`
([httpcache.ini für Varnish](einstellungen-in-httpcache-ini.md#scope)).

## Prüfen

```bash
# anonym: cachebar, beim zweiten Abruf ein HIT
curl -sI -H 'Host: www.example.com' http://127.0.0.1/ | grep -i -E 'cache-control|x-cache'
# angemeldet: das Sitzungs-Cookie aus dem Browser kopieren
curl -sI -H 'Host: www.example.com' -H 'Cookie: is_logged_in=true; eZSESSID...=...' http://127.0.0.1/ \
  | grep -i -E 'cache-control|x-cache'
# Cache-Control: private, no-store     X-Cache: PASS (oder MISS bei hit-for-miss)
```

Die mitgelieferte `varnishtest`-Datei `share/varnish/tests/anonymous-signed-in-and-purges.vtc` prüft dasselbe: Eine
Anfrage mit `is_logged_in=true` und eine mit einem Cookie `eZSESSID...` erreichen jedes Mal das Backend.

## Verwandte Seiten

- [Die VCL erklärt](die-vcl-erklaert.md#vcl_recv)
- [Sicherheit](sicherheit.md)
- [Sitzungen](../sitzungen.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

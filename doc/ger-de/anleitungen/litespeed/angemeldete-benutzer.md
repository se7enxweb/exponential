---
title: Angemeldete Benutzer mit LiteSpeed Cache
audience: admin, hosting, developer
summary: Wie Exponential Seiten angemeldeter Benutzer mit LSCache aufbewahrt - der private Cache für zwei Minuten (Standard), Teilen nach Rollen mit dem Cookie _lscache_vary oder gar kein Caching - warum ein angemeldeter Besucher nie die anonyme Kopie erhält, wie ein POST des Benutzers seine privaten Seiten leert, und die Client-IP im privaten Schlüssel von LSCache.
keywords: angemeldete Benutzer, privater Cache, private,max-age=120, PrivateMaxAge, SignedIn, private, vary, bypass, _lscache_vary, X-LiteSpeed-Vary, Cache nach Rollen, Rollen, Limitierungen, Owner, private,*, PurgeOwnPrivate, is_logged_in, eZSESSID, Client-IP, Kontoleiste, JavaScript, ESI, signed-in users, private cache
type: guide
---
# Angemeldete Benutzer

[LiteSpeed-Anleitung](README.md) · Zurück: [Einrichtung](einrichtung-schritt-fuer-schritt.md) · Weiter: [Leeren](leeren.md)

## Die drei Modi

`httpcache.ini [LiteSpeedSettings] SignedIn`:

| Modus | Header auf der Inhaltsansicht eines angemeldeten Benutzers | Wann |
|---|---|---|
| `private` (Standard) | `X-LiteSpeed-Cache-Control: private,max-age=120` (`PrivateMaxAge`) | Seiten zeigen eigene Daten des Mitglieds (ein Name in der Kopfzeile, Abstimmknöpfe). LSCache bewahrt jede Seite nur für diesen Besucher auf. |
| `vary` | `public,max-age=300` mit dem Rollenwert im Cookie `_lscache_vary` | Seiten zeigen nichts vom Benutzer. Benutzer mit denselben Rollen und Zuweisungs-Limitierungen teilen eine Kopie. Ein Benutzer, dessen Richtlinien davon abhängen, wer er ist (Limitierungen wie Owner, Group, User_Section, User_Subtree), fällt auf `private` zurück. |
| `bypass` | `no-cache` | Nichts eines angemeldeten Besuchers darf vom Server aufbewahrt werden. Der eigene HTTP-Cache des Kernels bedient ihn weiter pro Rolle. |

Ein anonymer Besucher mit einer Sitzung (etwa einem Warenkorb) wird wie `private` behandelt: Seine Seiten werden nie
geteilt.

## Nie die anonyme Kopie

LSCache unterscheidet seine öffentlichen Kopien von sich aus nach dem Cookie `_lscache_vary`, ohne Serverregel
(getestet auf OpenLiteSpeed 1.9.6). Exponential setzt es mit der Antwort der Anmeldung selbst, sodass schon die nächste
Seite nie die Kopie für anonyme Besucher ist: `signed-in` unter `private` und `bypass`, der Rollenwert unter `vary`,
`session` für einen anonymen Besucher mit Sitzung. Es wird wieder entfernt, wenn der Besucher weder das Cookie
`is_logged_in` noch ein Sitzungs-Cookie hat. Eine Antwort, die es setzt, wird nie aufbewahrt.

`X-LiteSpeed-Vary: cookie=<name>` (von LiteSpeed dokumentiert) unterschied auf OpenLiteSpeed 1.9.6 nicht (getestet),
deshalb verlässt sich Exponential auf beiden Editionen auf `_lscache_vary`. Der Rollenwert ist ein HMAC der Rollen-IDs
und Limitierungswerte: Er verrät nichts über den Benutzer und ist nicht zu erraten.

## Eigene Änderungen

Sendet ein angemeldeter Besucher (oder einer mit Sitzung) ein Formular (POST), trägt die Antwort
`X-LiteSpeed-Purge: private,*` (`PurgeOwnPrivate=enabled`): Die Seiten, die LSCache nur für ihn aufbewahrt, werden
verworfen, und er sieht seine Änderung auf der nächsten Seite. Aus demselben Grund ist die private Lebensdauer kurz
(zwei Minuten).

## Der Schlüssel des privaten Caches

Auf OpenLiteSpeed 1.9.6 ist der private Cache nach Adresse, Query, **allen Cookies der Anfrage und der Client-IP**
geschlüsselt (getestet). Zwei Sitzungen bleiben getrennt; dieselbe Sitzung von einer anderen IP erhält eine eigene
Kopie. Zwei Folgen:

- `private,*` verwirft jede private Kopie dieser Client-IP, nicht nur die dieser Sitzung. Das kostet einige
  Render-Vorgänge, nie die Richtigkeit.
- Hinter einem vorgeschalteten Proxy, der die Client-IP verbirgt (nginx oder ein CDN vor LiteSpeed auf 127.0.0.1),
  teilen sich alle Besucher für diesen Schlüssel eine IP. Die Besucher bleiben durch ihre Cookies getrennt (jeder hat
  sein eigenes Sitzungs-Cookie), aber richten Sie die Real-IP-Behandlung von LiteSpeed für den Proxy ein, damit der
  Schlüssel die IP des Besuchers ist.

## Kontoleiste, Benachrichtigungen und Bearbeitungsknöpfe

Im Standard werden die Teile einer Seite, die einem Besucher gehören (Kontoleiste und Benutzermenü,
Benachrichtigungszähler, Bearbeitungsknöpfe und Formular-Token), nach dem Laden per JavaScript gefüllt, sodass dieselbe
Seite für viele Besucher aufbewahrt werden kann. LiteSpeed ESI ist die geplante Alternative für LiteSpeed Enterprise;
OpenLiteSpeed verarbeitet kein ESI (ein `<esi:include>` erreichte den Besucher roh, getestet), dort wird es also nie
eingeschaltet.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

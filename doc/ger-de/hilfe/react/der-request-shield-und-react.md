---
title: Der Request Shield und React
audience: admin, hosting
category: administration
order: 82
summary: Wie Request Shield und React-Site zusammenarbeiten - die eigenen Anfragen des Dienstes mit X-Exp-Self signiert, die Browserprüfung, die Besucher sehen können, der Rückfall des Kontaktformulars, und die Regel, mit der die Direktbearbeitung an die GraphQL-Adresse des Siteaccess senden darf.
keywords: Request Shield, exp_request_shield, X-Exp-Self, self.key, Signatur, Browserprüfung, 429, EXP-POST, 405, graphql/query, Direktbearbeitung, Regel, Ausnahme, Tempolimit, eigene Anfragen
type: help
---
# Der Request Shield und React

Der Request Shield prüft jede Anfrage, bevor der Kernel startet. React bringt einen fleißigen Client (den SSR-Dienst)
und, für Redakteure, Sendungen an die API. Für beides ist gesorgt.

## Die eigenen Anfragen des Dienstes sind signiert

Der Dienst fragt die Site von einer Adresse aus nach vielen Seiten. Er signiert seine serverseitigen Anfragen
(GraphQL-Abfragen, das Lesen des Heads von media, Prüfungen von Video-Vorschaubildern) mit **`X-Exp-Self`**, einem
HMAC mit dem Schlüssel der Installation `var/request-shield/cache/self.key`, derselben Signatur, die der Shield für
die eigenen Anfragen des Kernels bildet. Der Shield lässt eine gültig signierte Anfrage zwei Minuten lang an seinen
Besucherprüfungen vorbei, nur für die signierte Adresse. Eine Signatur gewährt keine Rechte: Richtlinien, Sessions und
Formular-Tokens gelten weiter.

- Der Dienst läuft unter dem Benutzer der Site und kann den Schlüssel daher lesen. Kopieren Sie den Schlüssel nie
  anderswohin.
- Halten Sie die Uhr des Servers richtig (NTP): Die Signatur trägt ihre Zeit.
- Kein Shield installiert, keine Schlüsseldatei: Die Anfragen gehen unsigniert hinaus.

## Besucher

Besucher können vor Anmeldung und Registrierung die Browserprüfung sehen, wie auf jeder Seite der Website:
[Die Browserprüfung](die-browserpruefung-einen-moment-bitte.md). Das React-Kontaktformular sendet normal, wenn der
Shield die Prüfung verlangt.

## Die Direktbearbeitung braucht ein POST an die API

Der Editor sendet seine Entwürfe mit `POST` an `<Präfix des Siteaccess>/graphql/query`. Lehnen die Regeln des Shields
ein `POST` dorthin ab (Antwort 405, Regel `EXP-POST` im Protokoll), kann die Direktbearbeitung nicht speichern.
Erlauben Sie `POST` an diese Adresse in der eigenen Regeldatei der Site. Der Kernel verlangt weiterhin für jede
Änderung das Formular-Token der Session, und anonyme Sendungen lehnt der Kernel ab (403). Ausnahmen beschreibt das
[Kochbuch des Request Shields](../request-shield/kochbuch.md).

## Verwandte Seiten

- [Request Shield: hier beginnen](../request-shield/README.md)
- [Direktbearbeitung speichert nicht](direktbearbeitung-speichert-nicht.md)

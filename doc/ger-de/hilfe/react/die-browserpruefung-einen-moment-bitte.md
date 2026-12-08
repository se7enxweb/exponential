---
title: "Die Browserprüfung: „Einen Moment, bitte“"
audience: user, editor, admin
category: getting-started
order: 8
summary: Die Seite „One moment, please - Your browser is being checked“, die eine React-Site vor der Anmeldung, der Registrierung oder einer Formularsendung zeigen kann - warum sie erscheint, warum ihr Status 429 ist und was zu tun ist, wenn sie nicht verschwindet.
keywords: One moment, please, Einen Moment, bitte, Browserprüfung, 429, Too Many Requests, Request Shield, Challenge, Anmeldung, user/login, user/register, Cookies, JavaScript, Datenschutz-Erweiterung, Tempolimit
type: help
---
# Die Browserprüfung: „Einen Moment, bitte“

Manchmal erscheint vor der Anmeldeseite, dem Registrierungsformular oder nach einer Formularsendung kurz eine Seite:

> **One moment, please**
> Your browser is being checked. This takes a moment and happens only once.

(Auf Deutsch: „Einen Moment, bitte. Ihr Browser wird geprüft. Das dauert einen Moment und geschieht nur einmal.“
Die Texte der Prüfseite stellt die Website ein.)

Das ist die **Browserprüfung** des Request Shields, des Filters vor der Website. Sie ist kein Fehler und kommt nicht
von React: Dieselbe Prüfung schützt auch die PHP-Seiten der Website.

## Was geschieht

1. Der Shield bittet Ihren Browser zu zeigen, dass er ein echter Browser ist.
2. Der Browser löst die Prüfung selbst mit JavaScript, in einem Bruchteil einer Sekunde. Es gibt kein Rätsel.
3. Der Browser bewahrt einen Passierschein in einem Cookie auf und geht weiter zur gewünschten Seite.

Die Seite wird mit dem HTTP-Status **429** gesendet. Das ist bei dieser Prüfung normal; ein Browser macht einfach
weiter.

## Wann sie erscheint

- Immer vor der Anmeldeseite (`user/login`) und der Registrierung (`user/register`), einmal pro Passierschein.
- Nach vielen Seiten in kurzer Zeit von einer Adresse (mehr als 120 pro Minute), zum Beispiel wenn viele Menschen
  über denselben Büro- oder Schulanschluss surfen.
- Nach vielen Suchen in einer Minute.

## Wenn sie nicht verschwindet

- **Erlauben Sie JavaScript und Cookies** für diese Website. Eine Datenschutz-Erweiterung, die eines davon blockiert,
  verhindert den Abschluss der Prüfung; die Prüfseite sagt, was fehlt.
- **Laden Sie neu**, sobald die Erweiterung die Website zulässt.
- Sieht Ihr ganzes Büro die Prüfung gleichzeitig, sagen Sie es dem Administrator der Website: Der Shield sieht Sie
  vielleicht alle als eine Adresse.

## Für Administratoren

Die Zeilen der Prüfung stehen unter **Setup > Request Shield > Protokoll** mit Regel-IDs wie `EXP-LOGIN`, `EXP-PACE`
oder `EXP-SEARCHES`. Das React-Kontaktformular geht selbst mit der Prüfung um: Verlangt der Shield sie, sendet das
Formular normal. Siehe [Fehlersuche im Request Shield](../request-shield/fehlersuche.md) und
[Der Request Shield und React](der-request-shield-und-react.md).

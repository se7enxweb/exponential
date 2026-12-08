---
title: Formulare und das Kontaktformular
audience: user, editor, website-creator, admin
category: website-creation
order: 11
summary: Wie Formulare auf einer React-Site funktionieren - jedes Formular sendet mit den Feldnamen von media an den Kernel, das React-Kontaktformular sendet im Hintergrund und fällt auf eine normale Sendung zurück, das Formular „Passwort vergessen“, und warum Anmeldung und Registrierung pro Session behandelt werden.
keywords: Formulare, Kontaktformular, ng_contact_form, content/action, gesammelte Informationen, Formularsendung, Passwort vergessen, user/forgotpassword, UserEmail, Formular-Token, Prüfung, Browserprüfung, Request Shield, ohne JavaScript
type: help
---
# Formulare und das Kontaktformular

## Die Regel: Der Kernel beantwortet jedes Formular

Der SSR-Dienst zeichnet nur Seiten. Jede Sendung (`POST`) geht an den Exponential-Kernel, der die Eingaben prüft,
seine Workflows ausführt und mit seiner eigenen Seite antwortet. So hat jedes Formular einer React-Site die Prüfung,
die Fehlermeldungen, die Formular-Tokens und die Rechteprüfung des Kernels, und jedes Formular funktioniert ohne
JavaScript.

## Das Kontaktformular

Eine Kontaktseite (Klasse `ng_contact_form`) zeichnet React mit denselben Feldern, Beschriftungen und demselben
Markup wie das Media-Design. Beim Senden:

1. Das Formular sendet im Hintergrund (`fetch`) mit den Feldnamen von media an `content/action` des Kernels, wie es
   das Formularskript von media tut.
2. Verlangt der Request Shield seine Browserprüfung, fällt das Formular auf eine normale Sendung zurück; die Nachricht
   kommt trotzdem an.
3. Ohne JavaScript ist es von Anfang an eine normale Sendung.

In jedem Fall landen Sie auf der Seite „gesammelte Informationen“ des Kernels, wie bei media. Die Felder des Formulars
kommen aus der API; auf einem Kernel ohne sie zeichnet PHP die Kontaktseite.

## Das Formular „Passwort vergessen“

`user/forgotpassword` zeichnet React für Besucher ohne Session (Schalter `user/forgotpassword` in `enabledModules`).
Es sendet Ihre E-Mail-Adresse (`UserEmail`) an den Kernel; die Antwort (Link gesendet, unbekannte Adresse) ist die
Seite des Kernels.

## Anmeldung, Registrierung und Profil

Diese Formulare hängen von der Session des Besuchers ab: Jede Anzeige der Anmeldeseite trägt eine neue
Passkey-Challenge, das Registrierungsformular ist ein Konto-Entwurf der Session. React zeichnet sie nur, wenn sie
eingeschaltet sind, dann für jeweils eine Session und nie gecacht; sonst, und für einen Besucher mit Session, zeichnet
PHP sie. Siehe [Anmelden und Ihr Konto](anmelden-und-ihr-konto.md).

## Verwandte Seiten

- [Die Browserprüfung: „Einen Moment, bitte“](die-browserpruefung-einen-moment-bitte.md)
- [Der Request Shield und React](der-request-shield-und-react.md)

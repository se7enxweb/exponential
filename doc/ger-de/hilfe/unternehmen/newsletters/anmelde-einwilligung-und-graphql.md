---
title: Einwilligung bei der Anmeldung und der Newsletter in der GraphQL-API
audience: businesses, admin, developer, sales-marketing
category: business-solutions
order: 45
summary: Was cjw_newsletter 5.0.0 bei der Anmeldung ändert - ein Einwilligungstext mit Version und Kästchen zum Ankreuzen, dieselbe Antwort für jede Adresse, eine Mail-Grenze pro Adresse - und wie ein Headless-Frontend Anmeldung, Bestätigung und Abmeldung über die GraphQL-API von Exponential 6.0.15 anbietet, mit anonymen Aufrufen, Ratenbegrenzungen und Ereignissen.
keywords: Einwilligungstext, Einwilligungsversion, ConsentSettings, Anmeldung, Anmeldeformular, Double-Opt-in, dieselbe Antwort für jede Adresse, Ratenbegrenzung, SubscribeLimitPerAddress, GraphQL, Headless, newsletterSubscribe, newsletterConfirm, newsletterUnsubscribe, PublicListList, ConfirmUrl, anonyme Mutationen, API-Schlüssel, Webhooks, Ereignisse, consent text, consent version, sign-up, rate limit, anonymous mutations, API key, events
type: help
---
# Einwilligung bei der Anmeldung und der Newsletter in der GraphQL-API

Können Sie zeigen, welchem Text ein Abonnent zugestimmt hat? Kann ein Headless-Frontend die Anmeldung zum Newsletter
anbieten? Diese Seite beantwortet beides. Sie richtet sich an die Person, die für die Einwilligung verantwortlich ist,
an den Administrator und an die Entwickler eines Frontends. Alles hier erfordert **cjw_newsletter 5.0.0** oder neuer;
der GraphQL-Teil erfordert außerdem **Exponential 6.0.15 oder neuer** mit eingeschalteter GraphQL-API.

> **Hinweis**
> Diese Seite beschreibt, was die Software anzeigt und festhält. Sie ist keine Rechtsberatung. Lassen Sie den Wortlaut
> der Einwilligung von Ihrem Anwalt oder Datenschutzbeauftragten prüfen.

## Inhalt

1. [Der Einwilligungstext im Anmeldeformular](#der-einwilligungstext-im-anmeldeformular)
2. [Text und Version festlegen](#text-und-version-festlegen)
3. [Was festgehalten wird](#was-festgehalten-wird)
4. [Dieselbe Antwort für jede Adresse](#dieselbe-antwort-für-jede-adresse)
5. [Mail-Grenze pro Adresse](#mail-grenze-pro-adresse)
6. [Der Newsletter in der GraphQL-API](#der-newsletter-in-der-graphql-api)
7. [Anonyme Aufrufe](#anonyme-aufrufe)
8. [Ratenbegrenzungen der API](#ratenbegrenzungen-der-api)
9. [Ereignisse für Webhooks und Subscriptions](#ereignisse-für-webhooks-und-subscriptions)
10. [Checkliste Einwilligung und API](#checkliste-einwilligung-und-api)

## Der Einwilligungstext im Anmeldeformular

Das Anmeldeformular (`/newsletter/subscribe`) zeigt jetzt einen Einwilligungstext mit einem Kästchen. Der Besucher muss
das Kästchen ankreuzen, um sich anzumelden. Hat eine Liste einen eigenen Text, zeigt das Formular auch diesen, jeweils
mit einem eigenen Kästchen.

Das Formular sendet die Version des Textes mit, den es gezeigt hat. Was, wenn Sie den Text geändert haben, während der
Besucher das Formular offen hatte? Die Anmeldung wird abgelehnt, und der Besucher sieht das Formular erneut mit dem
aktuellen Text. Nichts wird gespeichert oder versendet.

Das Double-Opt-in bleibt, wie es ist: Das Abonnement zählt erst, wenn der Besucher auf den Link in der Bestätigungsmail
klickt ([Opt-in und Einwilligung](opt-in-und-einwilligung.md#double-opt-in-für-öffentliche-anmeldungen)).

## Text und Version festlegen

Der Text steht in `cjw_newsletter.ini [ConsentSettings]`, pro Siteaccess (ein Text pro Sprache) oder für die ganze
Installation in `settings/override/cjw_newsletter.ini.append.php`:

```ini
[ConsentSettings]
# die Version erhöhen, sobald sich der Text ändert
Version=2026-12
# reiner Text; leer: der Standardtext des Pakets, in die Sprache des Siteaccess übersetzt
Text=Ja, ich möchte den Newsletter der Beispiel GmbH per E-Mail erhalten ...
# eigener Text und eigene Version einer Liste, nach der ID ihres Inhaltsobjekts (beides nötig)
ListVersion[123]=mitglieder-1
ListText[123]=Ja, ich möchte den Mitglieder-Newsletter erhalten ...
```

- Die mitgelieferten Einstellungen haben `Version=1` und einen leeren `Text`: einen kurzen Standardtext auf Englisch und
  Deutsch. Prüfen Sie ihn und legen Sie Ihren eigenen fest.
- Ein leeres `Version=` schaltet die Einwilligung aus. Das Formular fragt dann keine ab, wie vor 5.0.0, und die API
  bietet keine Liste an.
- **Erhöhen Sie `Version` bei jeder Änderung von `Text`.** Sonst bezeichnet eine Version auf den Abonnements zwei
  verschiedene Texte.

Leeren Sie nach einer Änderung den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`).

## Was festgehalten wird

- Jedes neue Abonnement speichert die Version der Einwilligung und den Kanal: `form` (Formular) oder `graphql`. Die
  Abonnement-Seite der Administration zeigt das in der Zeile **Einwilligung** als `<Version> (<Kanal>)`.
- Mit den E-Mail-Einstellungen von Exponential 6.0.15 bekommt das
  [Einwilligungsprotokoll](opt-in-und-einwilligung.md#das-einwilligungsprotokoll) eine Zeile für die Anmeldung:
  Quelle `signup`, Aktion `pending` und den genauen Text mit Version und Kanal.
- Die Bestätigung und die Abmeldung werden wie bisher festgehalten.

## Dieselbe Antwort für jede Adresse

Kann ein Fremder herausfinden, ob eine Adresse auf Ihrer Liste steht, indem er sie anzumelden versucht? Nein.

- Das Formular prüft jedes Feld (eine Liste gewählt, eine gültige Adresse, das Kästchen der Einwilligung), bevor es die
  Adresse nachschlägt. Eine bekannte und eine neue Adresse bekommen dieselben Warnungen und dieselbe Seite.
- Eine neue Adresse bekommt die Opt-in-Mail.
- Eine bekannte Adresse bekommt eine Informationsmail mit dem Link zu ihrer Einstellungsseite. An dieser Person ändert
  sich nichts: weder die Listen noch der Name noch die Interessen.
- Eine Adresse auf der Blacklist oder der Sperrliste bekommt keine Mail, und die Seite sieht trotzdem gleich aus.

Die GraphQL-API antwortet genauso ([siehe unten](#der-newsletter-in-der-graphql-api)).

## Mail-Grenze pro Adresse

Jede Adresse bekommt standardmäßig höchstens **3 Anmeldemails pro Tag**: Opt-in- und Informationsmails, über das
Formular und die API zusammen. Über der Grenze geht keine weitere Mail hinaus, und die Seite bleibt gleich.

```ini
[GraphQLSettings]
SubscribeLimitPerAddress=3
SubscribeLimitPerAddressWindow=86400
```

Die Grenze nutzt den Ratenbegrenzer der GraphQL-API von Exponential 6.0.15. Ein Kernel ohne ihn hat im Formular keine
solche Grenze.

## Der Newsletter in der GraphQL-API

Ein Headless-Frontend (Next.js, Nuxt, Astro, eine App) kann Anmeldung, Bestätigung und Abmeldung über die GraphQL-API
der Website (`/api/graphql`) anbieten. Derselbe Code bedient das HTML-Formular, deshalb prüfen beide gleich, antworten
gleich und halten dieselbe Einwilligung fest ([GraphQL-API](../../../funktionen/6.0/graphql.md)).

Voraussetzungen:

- Exponential 6.0.15 oder neuer mit eingeschalteter API (`./console exp:graphql:enable`).
- Die Listen, die die API anbietet, pro Siteaccess in `cjw_newsletter.ini [GraphQLSettings] PublicListList[]`
  genannt (IDs der Inhaltsobjekte). Solange Sie keine nennen, zeigt das Schema nichts vom Newsletter.
- Ein Einwilligungstext für jede angebotene Liste. Eine genannte Liste ohne Text wird weggelassen, mit einer Warnung im
  Protokoll.

Optional: Mit `ConfirmUrl` verlinken die Mails einer Anmeldung über die API auf die Bestätigungsseite Ihres Frontends.
Der Wert muss eine `https:`-Adresse mit `{hash}` sein:

```ini
[GraphQLSettings]
PublicListList[]=123
ConfirmUrl=https://front.example.org/newsletter/confirm/{hash}
```

Was ein Frontend aufruft:

| Aufruf | Antwort |
|---|---|
| `{ newsletterLists { id name consent { version text } } }` | Die angebotenen Listen mit dem Einwilligungstext und der Version, die angezeigt werden |
| `newsletterSubscribe(email:, lists:, consentVersion:)` | `ACCEPTED` für jede gültige Anmeldung, unabhängig vom Zustand der Adresse |
| `newsletterConfirm(hash:)` | `CONFIRMED` und die IDs der Listen |
| `newsletterUnsubscribe(hash:)` | `UNSUBSCRIBED`, auch wenn das Abonnement schon beendet ist |

```graphql
mutation ($email: String!, $lists: [NewsletterListChoice!]!, $version: String!) {
  newsletterSubscribe(email: $email, lists: $lists, consentVersion: $version) { status }
}
```

Das Frontend zeigt genau den Text, den `newsletterLists` liefert, und nennt dessen Version in `newsletterSubscribe`.
Eine Anmeldung mit einer älteren Version wird mit `BAD_USER_INPUT` abgelehnt, und die Meldung nennt die aktuelle
Version. Die Links in den Newslettern selbst und die Abmeldung mit einem Klick in Mail-Programmen zeigen weiterhin auf
die Website.

Die vollständige Referenz mit dem Schema, den Fehlern und Beispielen in `curl` und JavaScript ist
[graphql.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.0.0/doc/graphql.md) des Pakets.

## Anonyme Aufrufe

Besucher eines Frontends sind nicht angemeldet. Die drei Mutationen des Newsletters ändern keine Inhalte, arbeiten nur
mit den öffentlichen Listen, haben eigene Ratenbegrenzungen und antworten für jede Adresse gleich. Deshalb stehen sie
anonymen Aufrufern offen, während `graphql.ini [GraphQLSettings] AnonymousMutations` für Inhalte `disabled` bleibt.

Mit **Exponential 6.0.15 oder neuer** und **cjw_newsletter 5.0.0** kann der Browser eines Besuchers
`newsletterSubscribe`, `newsletterConfirm` und `newsletterUnsubscribe` direkt aufrufen, ohne sich anzumelden. Der
Kernel erlaubt einer Schema-Erweiterung, ihre eigenen Mutationen zu nennen, die anonymen Aufrufern offenstehen, und
der Newsletter nennt genau diese drei. Alle anderen Regeln bleiben: Mutationen eingeschaltet, nur `POST`, das
Formular-Token bei einer Anfrage mit Sitzung. Eine Anfrage, die zusätzlich eine Inhalts-Mutation enthält, wird
weiterhin mit `FORBIDDEN` abgelehnt. Die Rolle Anonymous braucht weiterhin die Newsletter-Richtlinien
`newsletter/subscribe`, `newsletter/configure` und `newsletter/unsubscribe`, wie für die HTML-Seiten.

Eine Möglichkeit, keine Pflicht: Der Server des Frontends (ein Route Handler in Next.js, eine Server-Route in Nuxt)
kann die API mit einem persönlichen API-Schlüssel mit dem Bereich `graphql:write` aufrufen, zum Beispiel um selbst
pro Besucher zu begrenzen. Erhöhen Sie `SubscribeLimitPerClient` für diesen Schlüssel, weil alle seine Aufrufe als ein
Aufrufer zählen, und behalten Sie die Grenze pro Adresse bei. Setzen Sie für den Newsletter nicht
`AnonymousMutations=enabled`: Das öffnet jede Inhalts-Mutation für die Rolle Anonymous.

Legen Sie einen API-Schlüssel nie in Code ab, der im Browser des Besuchers läuft.

## Ratenbegrenzungen der API

Zusätzlich zu den eigenen Anfragegrenzen der API:

| Einstellung (`[GraphQLSettings]`) | Standard | Zählt |
|---|---|---|
| `SubscribeLimitPerClient`, `SubscribeLimitPerClientWindow` | 10 pro 3600 s | Anmeldungen pro Aufrufer (IP-Adresse, Benutzer oder API-Schlüssel) |
| `HashLimitPerClient`, `HashLimitPerClientWindow` | 30 pro 3600 s | Bestätigungen und Abmeldungen pro Aufrufer |
| `SubscribeLimitPerAddress`, `SubscribeLimitPerAddressWindow` | 3 pro 86400 s | Anmeldemails pro Adresse, Formular und API zusammen |

Über einer Grenze pro Aufrufer lautet die Antwort `RATE_LIMITED`, mit den Sekunden bis zum nächsten Versuch, und nichts
wird gespeichert oder versendet. Über der Grenze pro Adresse bleibt die Antwort `ACCEPTED`, sodass die Grenze nichts
verrät. `0` schaltet eine Grenze aus.

## Ereignisse für Webhooks und Subscriptions

Wird ein Abonnement bestätigt oder beendet, über welchen Kanal auch immer (die Website, die API, die Administration,
Anmeldung per E-Mail), schreibt der Newsletter ein Ereignis der Art `mutation` in das Ereignisjournal von GraphQL:
`newsletterSubscriptionConfirmed` oder `newsletterUnsubscribed`, mit der Liste. Das Ereignis nennt die Liste, nie die
Person. Ein Import schreibt keine Ereignisse.

Ein Webhook, der sie empfängt, zum Beispiel für ein CRM:

```ini
[GraphQLWebhook_crm]
URL=https://crm.example.org/hooks/newsletter
Events[]=mutation
ClassList[]=cjw_newsletter_list
```

Wie Webhooks und Subscriptions allgemein funktionieren:
[GraphQL-API, Echtzeit](../../../funktionen/6.0/graphql.md#echtzeit-webhooks-und-subscriptions).

## Checkliste Einwilligung und API

- [ ] cjw_newsletter 5.0.0 oder neuer ist installiert.
- [ ] Ein eigener Einwilligungstext pro Sprache ist gesetzt und von Ihrem Anwalt oder Datenschutzbeauftragten geprüft.
- [ ] Eine Regel im Team: Jede Änderung des Textes erhöht `Version`.
- [ ] Eine Testanmeldung zeigt die Version und den Kanal `form` auf der Abonnement-Seite und eine Zeile im
      Einwilligungsprotokoll.
- [ ] Für ein Frontend: Exponential 6.0.15 oder neuer, API eingeschaltet, `PublicListList[]` und `ConfirmUrl` gesetzt.
- [ ] Die Rolle Anonymous hat `newsletter/subscribe`, `newsletter/configure` und `newsletter/unsubscribe`; eine
      Anmeldung aus dem Browser ohne Anmeldung am Konto funktioniert.
- [ ] Webhooks mit `ClassList[]=cjw_newsletter_list` gefiltert, wo Sie nur Newsletter-Ereignisse wollen.

## Verwandte Seiten

- [Newsletter für Unternehmen](README.md)
- [Opt-in und Einwilligung](opt-in-und-einwilligung.md)
- [Listen und Abonnements](listen-und-abonnements.md)
- [GraphQL-API](../../../funktionen/6.0/graphql.md)
- [Einwilligung und Formulare](../sicherheit/einwilligung-und-formulare.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->

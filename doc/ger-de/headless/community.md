# Community: Kommentare, Bewertungen, Umfragen

**Worum es geht.** Der Bereich `community` ([Funktionsbereiche](funktionsbereiche.md)) gibt Frontends Kommentare zu
Inhalten, Bewertungen von Produkten mit Sternen und Ergebnisse von Umfragen. Kommentare und Bewertungen sind
Inhaltsobjekte unter ihrem Knoten (Klassen aus `expservices.ini [Community]`).

| Operation | REST (unter `/api/content/v1/community`) | GraphQL | Richtlinie | Was |
|---|---|---|---|---|
| `community.comments.list` | `GET /comments?nodeId=` | `communityCommentsList` | öffentlich | Kommentare unter einem Knoten |
| `community.comments.add` | `POST /comments` | `communityCommentsAdd` | `content/create` der Klasse | `{nodeId, fields}` |
| `community.comments.moderate` | `POST /comments/{nodeId}/moderate` | `communityCommentsModerate` | `content/hide` | verbergen oder zeigen |
| `community.reviews.list` | `GET /reviews?nodeId=` | `communityReviewsList` | öffentlich | Bewertungen mit Durchschnitt und Sternen |
| `community.reviews.add` | `POST /reviews` | `communityReviewsAdd` | `content/create` | Bewertung 1 bis 5 |
| `community.polls.results` | `GET /polls/{nodeId}/results` | `communityPollsResults` | öffentlich | Stimmen und Prozent je Wahl |

**Wer.** Lesen folgt `content/read`; Schreiben braucht `content/create` der Klasse unter dem Knoten (Gäste, wenn die
anonyme Rolle es hat); Moderieren `content/hide`. Abstimmen ist eine Einsendung des Umfrageformulars über den Bereich
`forms`.

**Adressen.** Die Felder eines Eintrags folgen der Regel der GraphQL-API (graphql.ini): `HiddenFieldList[]` und
`HiddenDatatypeList[]` werden nie geliefert, ein E-Mail-Feld (`AnonymousHiddenDatatypeList[]`) nur angemeldeten
Anfragen, außer `AnonymousAllowedFieldList[]` nennt es. Ein anonymer Leser bekommt nie die Adresse eines Kommentators.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=community
```

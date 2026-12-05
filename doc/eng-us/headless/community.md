# Community: comments, reviews, polls

**What this is.** The feature set `community` ([Feature sets](feature-sets.md)) gives front ends comments on content,
reviews of products with their stars, and the results of polls. Comments and reviews are content objects below the
node they belong to (the classes of `expservices.ini [Community]`: `comment`, `review`, `poll` by default).

| Operation | REST (below `/api/content/v1/community`) | GraphQL | Policy | What |
|---|---|---|---|---|
| `community.comments.list` | `GET /comments?nodeId=[&order=oldest|newest&limit=&offset=]` | `communityCommentsList` | public | the comments below a node: author, published, hidden, the text fields |
| `community.comments.add` | `POST /comments` | `communityCommentsAdd` | `content/create` of the class below the node | `{nodeId, fields: {subject, author, message ...}}` |
| `community.comments.moderate` | `POST /comments/{nodeId}/moderate` | `communityCommentsModerate` | `content/hide` | `{action: hide|reveal}` for a comment or a review |
| `community.reviews.list` | `GET /reviews?nodeId=[&limit=]` | `communityReviewsList` | public | the reviews of a product, newest first, with `summary` (average, count, stars 1 to 5) |
| `community.reviews.add` | `POST /reviews` | `communityReviewsAdd` | `content/create` | `{nodeId, fields: {title, rating (1 to 5), body ...}}` |
| `community.polls.results` | `GET /polls/{nodeId}/results` | `communityPollsResults` | public | the question, votes and percent per choice |

```bash
curl -s -X POST https://www.example.com/api/content/v1/community/comments -H 'Content-Type: application/json' \
  -d '{"nodeId":331,"fields":{"subject":"Nice lamp","author":"Guest","message":"Bright and warm."}}'
```

**Who.** Reading follows `content/read`: a comment a moderator hid is gone for those who do not see hidden nodes.
Writing needs `content/create` of the class below the node, checked as the class list of the admin
(`canCreateClassList()`); a guest comments when the anonymous role has that policy. The fields are the text fields of
the class (string, text, rich text as paragraphs, boolean, integer, float, e-mail); another field answers 422 with its
name. Moderating needs `content/hide`.

**Voting** on a poll is a submission of the poll's form: the set `forms` (`forms.submit` with the choice id), so
anonymous and unique voting follow `collect.ini` as on the site.

**Addresses.** The fields of an entry follow the rule of the GraphQL API (graphql.ini): `HiddenFieldList[]` and
`HiddenDatatypeList[]` are never answered, and an e-mail field (`AnonymousHiddenDatatypeList[]`) only to signed-in
requests, unless `AnonymousAllowedFieldList[]` names it. An anonymous reader never gets a commenter's address.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=community
```

Tests: `tests/tests/kernel/classes/api/expApiCommunityOperationsTest.php` (no database).

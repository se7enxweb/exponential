# Proposal

Set 12 (webhooks), the open task of `add-api-webhooks-writes`: a grace period for the rotation of a signing secret, and
sending deliveries again. Meant for upstream.

## Why

A rotation replaced the signing secret at once, so every receiver had to be switched in the same moment or lose
deliveries; a delivery that was given up, or one a receiver lost after answering 2xx, could only be sent again by hand.

## What Changes

- `expGraphQLWebhooks::rotate( $name, $graceSeconds )`: the new secret stored as `rotateSecret()` stores it; with a
  grace period (at most 7 days) the old one is kept as `<secret name>.previous` and the end of the period in
  `var/<site>/graphql/webhooks/rotations.json`. Until then every request carries two signatures, the new secret's first:
  `X-Exponential-Signature: sha256=<new>, sha256=<old>` (the scheme the installation has always used; the plan's
  "v1=" stands for this, no second scheme is introduced, so existing receivers keep working outside a period). After it
  the old secret is removed and one signature is sent. A second rotation ends a running period; removing the end
  point removes both secrets.
- `expGraphQLWebhooks::verify()` accepts a header with several comma-separated values; the receiver examples of the
  documentation and `verifyWebhook()` of `@exponentialcms/client` do too.
- `expGraphQLWebhooks::replay( $deliveryId )` and `replayRange( $endpoint, $from, $to, $result )`: a delivery is sent
  again with its own delivery id (receivers de-duplicate by it): a given-up one from `failed/`, a sent one rebuilt from
  the event journal while the journal keeps the event; always through the outbox (the job queue keys a job by the
  delivery id). Refused, with a reason per delivery: still pending, no such delivery, the end point gone, the event no
  longer in the journal, the end point no longer asking for it, an event for one recipient (never to a webhook).
- Set webhooks: `webhooks.secret.rotate` takes `graceSeconds` and answers `graceUntil`; new `webhooks.replay` (one
  delivery, or an end point with from and to, at most 7 days and 100 deliveries); policy `graphql/administrate`, key
  scope `webhooks`, never public, problems named.

## Capabilities

### Modified Capabilities
- `api/webhooks`

## Impact

Kernel: `kernel/classes/graphql/expgraphqlwebhooks.php`, `kernel/classes/api/sets/expapiwebhookoperations.php`, EN and
DE documentation (webhooks API, events and webhooks: the receiver examples), tests. `@exponentialcms/client`
`verifyWebhook()`. No schema change, no setting.

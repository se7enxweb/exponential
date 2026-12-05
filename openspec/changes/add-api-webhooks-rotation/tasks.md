# Tasks

- [x] 1 expGraphQLWebhooks::rotate() with a grace period; two signatures; the old secret removed when it ends
- [x] 2 verify() and the receiver examples (docs, @exponentialcms/client verifyWebhook) accept several values
- [x] 3 replay() and replayRange(): own delivery id, through the outbox, reasons; never a recipient-only event
- [x] 4 webhooks.secret.rotate graceSeconds and graceUntil; webhooks.replay; problems named
- [x] 5 docs EN and DE; tests without a database; sandbox proof with a catcher, end point and folder removed
- [x] 6 the same on the console: exp:graphql:webhooks --rotate=<name> --grace=<seconds> and --replay=<delivery>

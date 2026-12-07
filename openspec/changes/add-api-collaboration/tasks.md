# Tasks

- [x] 1 expCollaborationActions (canOpen, messageRefusal, addMessage, markRead); item view and ezapprove Comment on it
- [x] 2 group manager refusal codes and new group id; inbox read filter and group counts (pages unchanged)
- [x] 3 set collaboration: groups (list, create, rename, delete), items (list, get, move, markRead), messages.add
- [x] 4 editorial.approval.comment on the shared rule (409 closed)
- [x] 5 policy collaboration/*, never public; problems named; off by default
- [x] 6 docs EN and DE, index rows; test without a database; sandbox proof (API and pages)
- [x] 7 a recipient-only event for a new message (never a webhook): collaboration.message.added from
      expCollaborationActions::addMessage(), each participant but the author, group members (at most 200); with it
      eZCollaborationItem::userIsParticipant() fixed for group participants

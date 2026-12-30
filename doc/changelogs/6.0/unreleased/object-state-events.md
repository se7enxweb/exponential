## 2026-12-29: Removing and ordering object states tells the listeners

### Fixed

- Fixed: Removing object states on the page of their group sends the event `content/state/cache` with the id of every
  removed state, and saving a new order sends `content/state/group/cache` with the id of the group. The page sent
  neither, so a listener that keeps states of its own, such as the one of Exponential Platform Legacy, went on showing
  the removed state and the old order. The REST service for states sends the event for a new order too.
- Fixed: Removing a state also sends `content/state/group/cache`, on the page and in the REST service, because the
  states that stay get new positions.

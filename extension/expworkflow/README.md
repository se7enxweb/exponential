# expworkflow: the Exponential workflow designer

Editorial workflows for Exponential 6, defined as data: stages, transitions between them and the actions that run
on a transition. A definition is validated in one pass before it is saved, and every finding names the stage or
transition it belongs to. Work that takes time runs on [expqueue](https://github.com/se7enxweb/expqueue).

Requires the extension expqueue (se7enxweb/expqueue) for actions, timers and job watching; expai and cjw_newsletter are
optional. The extension is not active by default: add `expworkflow` to `ActiveExtensions[]` as described in `INSTALL.md`.
Usage is in `USAGE.md`, the definition format and the runtime in `doc/index.md`, the invariants of the code in
`doc/invariants.md`.

The workflow editor bundles one third-party library, AntV X6 (MIT), under `design/admin4/javascript/vendor/x6/`;
its recipe is `build/x6/fetch.sh`, the licence text `design/admin4/javascript/licenses/x6-LICENSE`.

Copyright CJW Network and Exponential Foundation. All rights reserved.

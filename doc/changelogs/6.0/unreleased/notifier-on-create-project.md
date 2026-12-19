## 2026-12-19: A project created from the kernel requires symfony/notifier, so user notifications work out of the box

### Updated

- Updated: `composer create-project se7enxweb/exponential`, which the Exponential installer runs, now requires
  `symfony/notifier` (`^5.4 || ^6.4 || ^7.4 || ^8.0`) in the new project through `post-create-project-cmd`, so a
  plain installation delivers user notifications without a further step. The kernel itself keeps the package in
  `suggest` and `require-dev` only: a project that depends on the kernel never runs that script, so Exponential
  Platform Legacy 2.5 on Symfony 3.4 still installs it, and the Platform distributions on Symfony 5.4 and later
  require `symfony/notifier` themselves.

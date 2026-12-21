## 2026-12-17: The persistent class check of cjw_newsletter knows the sending brake of 5.3.0

### Updated

- Updated: cjw_newsletter 5.3.0 adds the table `cjwnl_send_brake` and its class `CjwNewsletterSendBrake` in
  `classes/deliverability`, and `cjwNewsletterPersistentClassesTest` reported the table without a class on every
  engine. The class is added to the list of later releases; like the others it is checked only once the installed
  package has it, so the test still passes with cjw_newsletter 5.2.0.

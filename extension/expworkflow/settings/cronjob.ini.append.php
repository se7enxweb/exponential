<?php /* #?ini charset="utf-8"?

# The cron part "expworkflow" (run it every minute, with the siteaccess of the workflow data):
#   * * * * * cd <installation> && php runcronjobs.php -s <siteaccess> -q expworkflow
# The sweep: fires overdue timers whose job is lost, handles lost watchers, recomputes moved dates.
# D:add-workflow-jobs-and-timers/10
[CronjobSettings]
ExtensionDirectories[]=expworkflow

[CronjobPart-expworkflow]
Scripts[]=expworkflow.php

*/ ?>

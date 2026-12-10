<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Thrown by expWorkflowMailLinkPorts::asUser() when the user of the link is gone or disabled at the switch; the
 * service answers it like D8 row 5. D:add-workflow-mail-approval-links/8
 */
class expWorkflowMailLinkUserException extends RuntimeException
{
}

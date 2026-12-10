<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The approval mail action with a recording mail transport and a fixed base address and key; everything else (users,
 * rights, content, ledger) is the kernel's. Registered only in tests. D:add-workflow-mail-approval-links/4
 */
class expWorkflowTestApprovalMailAction extends expWorkflowApprovalMailAction
{
    const KEY = 'test-key-0123456789abcdef0123456789abcdef';

    /** @var array list of array( to, subject, body ) */
    public static $mails = array();

    protected function ports()
    {
        if ( $this->ports === null )
        {
            $this->ports = new class( static function ( eZMail $mail )
            {
                expWorkflowTestApprovalMailAction::$mails[] = array( $mail->receiverText( false ), $mail->subject( false ), $mail->body( false ) );
                return true;
            } ) extends expWorkflowKernelApprovalMailPorts {
                public function baseUrl()
                {
                    return 'https://cms.example.org';
                }

                public function linkKey()
                {
                    return expWorkflowTestApprovalMailAction::KEY;
                }
            };
        }
        return $this->ports;
    }
}

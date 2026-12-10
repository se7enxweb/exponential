<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Where the webhook action and the dispatcher read hooks from; tests pass a fake, so they need no database.
 * D:add-workflow-integrations/4
 */
interface expWorkflowHookSource
{
    /** @return expWorkflowHook|null the hook with this name, enabled or not */
    public function fetchByName( $name );

    /** @return expWorkflowHook|null the hook with this id, enabled or not */
    public function fetchById( $id );

    /** @return expWorkflowHook[] enabled hooks with a matching event, in id order */
    public function enabledMatching( $identifier, $transition, $stage );

    /** @return expWorkflowHook[] enabled hooks with an entry for this site event and scope, in id order. D:add-newsletter-subscriber-webhooks/3 */
    public function enabledMatchingSiteEvent( string $event, string $scope ): array;
}

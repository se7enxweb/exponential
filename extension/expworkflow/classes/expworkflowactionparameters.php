<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Optional interface of an action: describes its parameters so the workflow editor can offer fields instead of JSON.
 * An action without it is edited as raw JSON.
 */
interface expWorkflowActionParameters
{
    /**
     * Field rows `array( name, type, options? )`. Types: `checkbox` (a list of values), `radio` (one value), `text`
     * (a string), `tokens` (recipient tokens: the known roles as checkboxes plus free `user:<id>` / `group:<id>`).
     * Options are a list of values or the name of a list the editor knows: `@hooks`, `@textAttributes` (string, text and XML text attributes of the bound classes), `@xmlAttributes` (the XML text
     * ones only), `@languages`, `@stageTransitions` (the person transitions leaving the stage that owns the entry).
     * Parameters outside this list are kept unchanged by the editor.
     *
     * @return array[]
     */
    public function parameterFields();
}

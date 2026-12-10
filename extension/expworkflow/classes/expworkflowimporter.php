<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One import source (kernel approval, wait-until-date, ...): reads raw data, returns definitions, bindings and a
 * report, writes nothing. D:add-workflow-webhooks-and-importers/11
 */
interface expWorkflowImporter
{
    /** @return string short source name, e.g. 'ezapprove'; the prefix of imported identifiers */
    public function source(): string;

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult;
}

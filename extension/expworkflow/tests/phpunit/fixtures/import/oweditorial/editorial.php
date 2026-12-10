<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

// settings/oweditorial.ini as parsed (section => key => value) plus the state group, per doc/import-formats.md.
return array(
    'ini' => array(
        'Workflows' => array( 'Workflows' => array( 'editorial' ) ),
        'editorial' => array(
            'FirstState' => 'draft',
            'none' => array( 'draft' => 'Create draft' ),
            'draft' => array( 'review' => 'Submit for review' ),
            'review' => array( 'draft' => 'Back to draft', 'published' => 'Publish' ),
            'published' => array( 'archived' => 'Archive' ),
        ),
        'notifications_published' => array( 'Alert' => 'Published', 'Notifications' => array( 'owner;;;' ) ),
        'dashboard_editorial' => array( 'IgnoreState' => array( 'archived' ) ),
    ),
    'groups' => array(
        array( 'identifier' => 'editorial', 'states' => array( 'none', 'draft', 'review', 'published', 'archived' ) ),
    ),
);

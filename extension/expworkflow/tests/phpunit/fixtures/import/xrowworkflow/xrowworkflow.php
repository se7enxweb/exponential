<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

// settings/xrowworkflow.ini as parsed plus the state group, per doc/import-formats.md.
return array(
    'ini' => array(
        'Settings' => array(
            'ReceiverArray' => array( 'editor@example.org' ),
            'DoNotValidateStartDate' => 'false',
            'ReplaceObjectPublishedWithField' => array( 'article' => 'start_date', 'event' => 'starts' ),
            'ReplaceObjectUnpublishedWithField' => array( 'article' => 'end_date' ),
            'Frobnicate' => 'x',
        ),
        'ReplaceObjectUnpublished_news' => array( 'DataTypeString' => 'ezdate' ),
    ),
    'groups' => array(
        array( 'identifier' => 'workflow_date', 'states' => array( 'online', 'offline', 'queue' ) ),
    ),
);

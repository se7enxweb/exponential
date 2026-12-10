<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

// Event type hideuntildate and its ezwaituntildatevalue rows (class/attribute names resolved), per doc/import-formats.md.
return array(
    'events' => array( array( 'workflow' => 4, 'type' => 'hideuntildate', 'data' => array( 'id' => 9, 'data_int1' => 0 ) ) ),
    'rows' => array( 'wait_until_date' => array(
        array( 'workflow_event_id' => 9, 'class' => 'article', 'attribute' => 'reveal', 'datatype' => 'ezdatetime' ),
        array( 'workflow_event_id' => 9, 'class' => 'page', 'attribute' => 'at', 'datatype' => 'eztime' ),
    ) ),
);

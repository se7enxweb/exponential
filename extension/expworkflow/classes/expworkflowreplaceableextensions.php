<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Lists the installed workflow extensions that this extension replaces, with the importer command or feature that
 * takes over. Detection works on plain arrays; installed() reads the INI files. D:add-workflow-webhooks-and-importers/15
 */
class expWorkflowReplaceableExtensions
{
    /**
     * @param array $map directory => "import:<source>" or "feature:<name>"
     * @param string[] $active directories of ActiveExtensions[] and ActiveAccessExtensions[]
     * @param string[] $eventTypes workflow.ini [EventSettings] AvailableEventTypes[]; a type belongs to a directory when
     *        its string contains the lower-cased directory name
     * @return array[] rows: directory, replacement, kind (import|feature), target, command (import:<source> for imports,
     *         '' for features), detected_by (extension|event_type)
     */
    public static function detect( array $map, array $active, array $eventTypes )
    {
        $activeLower = array_map( 'strtolower', array_map( 'strval', $active ) );
        $rows = array();
        foreach ( $map as $directory => $replacement )
        {
            $directory = (string) $directory;
            $needle = strtolower( $directory );
            $replacement = (string) $replacement;
            if ( $needle === '' || strpos( $replacement, ':' ) === false )
                continue;
            list( $kind, $target ) = explode( ':', $replacement, 2 );
            if ( !in_array( $kind, array( 'import', 'feature' ), true ) || $target === '' )
                continue;

            $by = null;
            if ( in_array( $needle, $activeLower, true ) )
                $by = 'extension';
            else
            {
                foreach ( $eventTypes as $type )
                {
                    if ( strpos( strtolower( (string) $type ), $needle ) !== false )
                    {
                        $by = 'event_type';
                        break;
                    }
                }
            }
            if ( $by === null )
                continue;
            $rows[] = array( 'directory' => $directory, 'replacement' => $replacement, 'kind' => $kind, 'target' => $target,
                             'command' => $kind === 'import' ? 'import --from=' . $target : '', 'detected_by' => $by );
        }
        return $rows;
    }

    /** @return array[] see detect(), from the INI files of the running siteaccess */
    public static function installed()
    {
        $map = (array) eZINI::instance( 'expworkflow.ini' )->variable( 'ReplaceableExtensions', 'Extensions' );
        $site = eZINI::instance( 'site.ini' );
        $active = array_merge( (array) $site->variable( 'ExtensionSettings', 'ActiveExtensions' ),
                               (array) $site->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) );
        $types = (array) eZINI::instance( 'workflow.ini' )->variable( 'EventSettings', 'AvailableEventTypes' );
        return self::detect( $map, $active, $types );
    }
}

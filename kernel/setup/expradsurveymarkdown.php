<?php
/**
 * The extension point survey as Markdown, in English and German: what exp:rad:survey prints with --format=markdown and
 * writes into the documentation with --write-docs. The text around the lists is written by hand and stays in the
 * pages; only what stands between the marks "generated: exp:rad:survey <part>" is replaced.
 *
 * Guide: doc/eng-us/bc/6.0/rad-extension-surface.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

if ( !class_exists( 'expRADSurveyMarkdown', false ) ) {
class expRADSurveyMarkdown
{
    /** The pages: language => page => what is written into it. */
    const PAGES = array(
        'eng-us' => array( 'doc/eng-us/bc/6.0/rad-extension-points.md'          => 'numbers',
                           'doc/eng-us/bc/6.0/rad-extension-surface.md'         => 'all' ),
        'ger-de' => array( 'doc/ger-de/bc/6.0/rad-erweiterungspunkte.md'        => 'numbers',
                           'doc/ger-de/bc/6.0/rad-erweiterungsoberflaeche.md'   => 'all' ) );

    /** The parts of the inventory, in the order they are printed. */
    const PARTS = array( 'settings', 'repositories', 'contracts', 'modules', 'runnables', 'callables', 'events', 'overrides', 'replaced', 'registries' );

    /**
     * The words of the generated parts, by language.
     *
     * @var array
     */
    protected static $Words = array(
        'eng-us' => array(
            'separator' => ',',
            'months' => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
            'numbers.title' => 'Extension points in numbers',
            'numbers.total' => '**%total extension points** in a fresh default installation of Exponential %version, measured %date (siteaccess `%siteaccess`, database %database).',
            'numbers.what' => 'The total is the sum of the groups below. Each entry belongs to one group and is added once; a group that only repeats entries of another one is not added.',
            'numbers.curated' => 'Of these ways to extend the system, **%total are explained one by one** in [Extension points](rad-extension-points.md) and on **Setup > RAD**; **%with_tool have a tool** that writes the code.',
            'numbers.own' => 'Every installation has its own numbers: each extension brings settings, views and templates. The page of each installation counts them live. Read yours with `./console exp:rad:survey` or on **Setup > RAD** (`/setup/rad`) in the administration.',
            'numbers.file' => 'The same numbers for programs and AI assistants: [`share/extension-points.json`](https://raw.githubusercontent.com/se7enxweb/exponential/main/share/extension-points.json).',
            'numbers.group' => 'Group', 'numbers.count' => 'Number', 'numbers.sum' => 'Total',
            'numbers.additional' => 'Also counted, **not added to the total**:',
            'numbers.figure' => 'Figure',
            'empty' => 'empty', 'none' => '*nothing*', 'alias' => '*alias*', 'unknown' => '**not declared**', 'nobody' => '*nothing yet*',
            'broken' => '**cannot work**: %why', 'yes' => 'yes', 'no' => 'no',
            'settings.head' => array( 'Section', 'Setting', 'Value', 'Declared in' ),
            'repositories.head' => array( 'INI', 'Section', 'Setting', 'Set by', 'Value' ),
            'contracts.head' => array( 'Contract', 'Kind', 'Methods', 'Implemented by' ),
            'interface' => 'interface', 'abstract class' => 'abstract class',
            'modules.head' => array( 'View', 'Needs', 'Parameters' ),
            'modules.policies' => 'policies: %list', 'modules.limitations' => 'limitations: %list', 'modules.named' => '%ordered + %named named',
            'runnables.head' => array( 'Kind', 'From', 'Number', 'Classes' ),
            'command' => 'commands', 'cronjob' => 'cronjob parts', 'view' => 'views',
            'callables.operators' => 'Operators (%count)', 'callables.functions' => 'Functions (%count)',
            'callables.head' => array( 'Name', 'Class', 'Declared in' ),
            'events.head' => array( 'Event', 'Kind', 'Announced in' ),
            'overrides.head' => array( 'Name', 'Replaces', 'With', 'Times' ),
            'replaced.head' => array( 'Class', 'Replaced by', 'Instead of' ),
            'registries.head' => array( 'Registry', 'Declared by', 'INI file', 'Entries', 'Also a setting that names a class', 'Added to the total', 'Waiting', 'Cannot work' ),
            'registries.waiting' => 'Entries waiting for an extension that is not active:',
            'registries.needs' => 'needs the class %class',
            'registries.broken' => 'Entries that cannot work:',
            'groups' => array(), 'additional' => array() ),
        'ger-de' => array(
            'separator' => '.',
            'months' => array( 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ),
            'numbers.title' => 'Erweiterungspunkte in Zahlen',
            'numbers.total' => '**%total Erweiterungspunkte** in einer frischen Standardinstallation von Exponential %version, gemessen am %date (Siteaccess `%siteaccess`, Datenbank %database).',
            'numbers.what' => 'Die Gesamtzahl ist die Summe der Gruppen unten. Jeder Eintrag gehört zu einer Gruppe und wird einmal addiert; eine Gruppe, die nur Einträge einer anderen wiederholt, wird nicht addiert.',
            'numbers.curated' => 'Von diesen Wegen, das System zu erweitern, sind **%total einzeln erklärt**, auf der Seite [Erweiterungspunkte](rad-erweiterungspunkte.md) und unter **Setup > RAD**; **%with_tool haben ein Werkzeug**, das den Code schreibt.',
            'numbers.own' => 'Jede Installation hat ihre eigenen Zahlen: Jede Erweiterung bringt Einstellungen, Views und Templates mit. Die Seite jeder Installation zählt sie live. Lesen Sie Ihre mit `./console exp:rad:survey` oder unter **Setup > RAD** (`/setup/rad`) in der Administration.',
            'numbers.file' => 'Dieselben Zahlen für Programme und KI-Assistenten: [`share/extension-points.json`](https://raw.githubusercontent.com/se7enxweb/exponential/main/share/extension-points.json).',
            'numbers.group' => 'Gruppe', 'numbers.count' => 'Anzahl', 'numbers.sum' => 'Gesamtzahl',
            'numbers.additional' => 'Ebenfalls gezählt, **nicht zur Gesamtzahl addiert**:',
            'numbers.figure' => 'Zahl',
            'empty' => 'leer', 'none' => '*nichts*', 'alias' => '*Alias*', 'unknown' => '**nicht deklariert**', 'nobody' => '*noch nichts*',
            'broken' => '**kann nicht funktionieren**: %why', 'yes' => 'ja', 'no' => 'nein',
            'settings.head' => array( 'Abschnitt', 'Einstellung', 'Wert', 'Deklariert in' ),
            'repositories.head' => array( 'INI', 'Abschnitt', 'Einstellung', 'Gesetzt von', 'Wert' ),
            'contracts.head' => array( 'Vertrag', 'Art', 'Methoden', 'Implementiert von' ),
            'interface' => 'Schnittstelle', 'abstract class' => 'abstrakte Klasse',
            'modules.head' => array( 'View', 'Braucht', 'Parameter' ),
            'modules.policies' => 'Richtlinien: %list', 'modules.limitations' => 'Einschränkungen: %list', 'modules.named' => '%ordered + %named benannt',
            'runnables.head' => array( 'Art', 'Aus', 'Anzahl', 'Klassen' ),
            'command' => 'Befehle', 'cronjob' => 'Cronjob-Teile', 'view' => 'Views',
            'callables.operators' => 'Operatoren (%count)', 'callables.functions' => 'Funktionen (%count)',
            'callables.head' => array( 'Name', 'Klasse', 'Deklariert in' ),
            'events.head' => array( 'Ereignis', 'Art', 'Angekündigt in' ),
            'overrides.head' => array( 'Name', 'Ersetzt', 'Durch', 'Anzahl' ),
            'replaced.head' => array( 'Klasse', 'Ersetzt durch', 'Statt' ),
            'registries.head' => array( 'Registry', 'Deklariert von', 'INI-Datei', 'Einträge', 'Zugleich eine Einstellung, die eine Klasse nennt', 'Zur Gesamtzahl addiert', 'Wartet', 'Kann nicht funktionieren' ),
            'registries.waiting' => 'Einträge, die auf eine nicht aktive Erweiterung warten:',
            'registries.needs' => 'braucht die Klasse %class',
            'registries.broken' => 'Einträge, die nicht funktionieren können:',
            'groups' => array(
                'settings' => 'Einstellungen, die eine Klasse nennen', 'repositories' => 'Stellen, an denen der Kernel sucht',
                'contracts' => 'Schnittstellen und abstrakte Klassen', 'views' => 'Modul-Views',
                'limitations' => 'Richtlinien-Einschränkungen', 'callables' => 'Template-Operatoren und -Funktionen',
                'events' => 'Ereignisse', 'overrides' => 'Template-Overrides', 'replaced' => 'ersetzte Kernel-Klassen',
                'runnables' => 'Befehle, Cronjob-Teile und Views als Klassen',
                'registries_added' => 'Registry-Einträge, die keine Klasse nennen' ),
            'additional' => array(
                'ini' => 'gelesene INI-Dateien',
                'aliases' => 'Einstellungen, deren Wert ein Alias ist, enthalten in den Einstellungen, die eine Klasse nennen',
                'broken' => 'Einstellungen, deren Wert wie eine Klasse aussieht und keine ist, enthalten in den Einstellungen, die eine Klasse nennen',
                'implemented' => 'Schnittstellen und abstrakte Klassen, die etwas implementiert, enthalten in den Schnittstellen und abstrakten Klassen',
                'modules' => 'Module', 'policies' => 'Richtlinienfunktionen',
                'operators' => 'Template-Operatoren, enthalten in den Template-Operatoren und -Funktionen',
                'functions' => 'Template-Funktionen, enthalten in den Template-Operatoren und -Funktionen',
                'runnable_commands' => 'Befehle, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen',
                'runnable_cronjobs' => 'Cronjob-Teile, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen',
                'runnable_views' => 'Views, enthalten in den Befehlen, Cronjob-Teilen und Views als Klassen',
                'ini_actions' => 'Aktionen von exp:ini, enthalten in den Einstellungen, die eine Klasse nennen',
                'ini_scope_providers' => 'Scope-Provider von exp:ini, enthalten in den Einstellungen, die eine Klasse nennen',
                'content_job_types' => 'Typen von Inhalts-Jobs, enthalten in den Einstellungen, die eine Klasse nennen',
                'registries' => 'Einträge aller Registries: in der Gesamtzahl als Einstellungen oder als Registry-Einträge, oder nur aufgeführt',
                'registries_declared' => 'in rad.ini deklarierte Registries',
                'registries_declared_by' => 'Quellen, die Registries deklarieren (der Kernel und Erweiterungen)',
                'registries_declared_entries' => 'Einträge der in rad.ini deklarierten Registries, enthalten in den Einträgen aller Registries',
                'registries_waiting' => 'Registry-Einträge, die auf eine nicht aktive Erweiterung warten',
                'registries_broken' => 'Registry-Einträge, die nicht funktionieren können' ) ) );

    /**
     * @param string $language eng-us or ger-de
     * @param string $key
     * @param array $replace placeholder => value
     * @return string|array
     */
    protected static function word( $language, $key, array $replace = array() )
    {
        $word = self::$Words[$language][$key];

        return is_string( $word ) ? strtr( $word, $replace ) : $word;
    }

    /**
     * A date written out: 30 December 2026, 30. Dezember 2026.
     *
     * @param string $language
     * @param string $date YYYY-MM-DD
     * @return string
     */
    protected static function date( $language, $date )
    {
        list( $year, $month, $day ) = array_map( 'intval', explode( '-', $date ) );
        $months = self::word( $language, 'months' );

        return $day . ( $language === 'ger-de' ? '. ' : ' ' ) . $months[$month - 1] . ' ' . $year;
    }

    /**
     * The languages the generated parts exist in.
     *
     * @return string[]
     */
    public static function languages()
    {
        return array_keys( self::$Words );
    }

    /**
     * The block "Extension points in numbers": made from the report alone, so that the committed JSON file and the
     * pages can be compared without an installation.
     *
     * @param array $report expRADNumbers::report() or committed()
     * @param string $language
     * @return string
     */
    public static function numbers( array $report, $language )
    {
        $separator = self::word( $language, 'separator' );
        $format    = function ( $number ) use ( $separator ) { return expRADNumbers::format( $number, $separator ); };

        $out  = '## ' . self::word( $language, 'numbers.title' ) . "\n\n";
        $out .= self::word( $language, 'numbers.total', array(
            '%total'      => $format( $report['total'] ),
            '%version'    => $report['version'],
            '%date'       => self::date( $language, $report['counted'] ),
            '%siteaccess' => $report['installation']['siteaccess'],
            '%database'   => $report['installation']['database'] ) ) . "\n";
        $out .= self::word( $language, 'numbers.what' ) . "\n\n";

        $rows = array();
        foreach ( $report['groups'] as $group )
            $rows[] = array( self::label( $language, 'groups', $group['key'], $group['label'] ), $format( $group['count'] ) );
        $rows[] = array( '**' . self::word( $language, 'numbers.sum' ) . '**', '**' . $format( $report['total'] ) . '**' );
        $out .= self::table( array( self::word( $language, 'numbers.group' ), self::word( $language, 'numbers.count' ) ), $rows ) . "\n";

        $out .= self::word( $language, 'numbers.curated', array( '%total' => $format( $report['curated']['total'] ), '%with_tool' => $format( $report['curated']['with_tool'] ) ) ) . "\n\n";
        $out .= self::word( $language, 'numbers.own' ) . "\n\n" . self::word( $language, 'numbers.file' ) . "\n\n";

        $labels = expRADNumbers::additional();
        $rows   = array();
        foreach ( $report['not_added_to_total'] as $key => $count )
            $rows[] = array( self::label( $language, 'additional', $key, isset( $labels[$key] ) ? $labels[$key] : $key ), $format( $count ) );

        return $out . self::word( $language, 'numbers.additional' ) . "\n\n"
               . self::table( array( self::word( $language, 'numbers.figure' ), self::word( $language, 'numbers.count' ) ), $rows );
    }

    /**
     * One part of the inventory.
     *
     * @param string $part one of PARTS
     * @param array $survey expRADSurvey::survey()
     * @param string $language
     * @return string
     */
    public static function part( $part, array $survey, $language )
    {
        return call_user_func( array( __CLASS__, 'part' . ucfirst( $part ) ), $survey, $language );
    }

    /** The settings that name a class, a table for each ini file. */
    protected static function partSettings( array $survey, $language )
    {
        $byFile = array();
        foreach ( $survey['settings'] as $setting )
            $byFile[$setting['ini']][] = $setting;

        $out = '';
        foreach ( $byFile as $ini => $settings )
        {
            $rows = array();
            foreach ( $settings as $setting )
                $rows[] = array( self::code( $setting['section'] ), self::code( $setting['variable'] ), self::code( $setting['value'] ),
                                 $setting['source'] !== '' ? self::code( $setting['source'] )
                                                           : self::word( $language, $setting['shape'] === 'alias' ? 'alias' : 'unknown' ) );
            $out .= "### $ini (" . count( $settings ) . ")\n\n" . self::table( self::word( $language, 'settings.head' ), $rows ) . "\n";
        }

        return $out;
    }

    /** The settings that name a place to look. */
    protected static function partRepositories( array $survey, $language )
    {
        $rows = array();
        foreach ( $survey['repositories'] as $place )
        {
            $values = array_values( array_filter( $place['values'], 'strlen' ) );
            $rows[] = array( self::code( $place['ini'] ), self::code( $place['section'] ), self::code( $place['variable'] ), self::code( $place['origin'] ),
                             count( $values ) ? implode( ', ', array_map( array( __CLASS__, 'code' ), $values ) ) : self::word( $language, 'empty' ) );
        }
        sort( $rows );

        return self::table( self::word( $language, 'repositories.head' ), $rows );
    }

    /** The interfaces and abstract classes, those with the most methods first. */
    protected static function partContracts( array $survey, $language )
    {
        $contracts = $survey['contracts'];
        usort( $contracts, function ( $a, $b ) {
            return $a['methods'] === $b['methods'] ? strcmp( $a['name'], $b['name'] ) : $b['methods'] - $a['methods'];
        } );
        $rows = array();
        foreach ( $contracts as $contract )
        {
            sort( $contract['implementations'] );
            $rows[] = array( self::code( $contract['name'] ), self::word( $language, $contract['kind'] ), $contract['methods'],
                             count( $contract['implementations'] ) ? implode( ', ', array_map( array( __CLASS__, 'code' ), $contract['implementations'] ) )
                                                                   : self::word( $language, 'nobody' ) );
        }

        return self::table( self::word( $language, 'contracts.head' ), $rows );
    }

    /** The modules with their views, policy functions and policy limitations. */
    protected static function partModules( array $survey, $language )
    {
        $modules = $survey['modules'];
        usort( $modules, function ( $a, $b ) { return strcmp( $a['name'] . ' ' . $a['path'], $b['name'] . ' ' . $b['path'] ); } );

        $out = '';
        foreach ( $modules as $module )
        {
            $limitations = array();
            foreach ( $module['limitations'] as $limitation )
                $limitations[] = $limitation['function'] . '/' . $limitation['limitation'];

            $out .= '### ' . $module['name'] . "\n\n" . self::code( $module['path'] );
            if ( count( $module['functions'] ) )
                $out .= '; ' . self::word( $language, 'modules.policies', array( '%list' => implode( ', ', array_map( array( __CLASS__, 'code' ), $module['functions'] ) ) ) );
            if ( count( $limitations ) )
                $out .= '; ' . self::word( $language, 'modules.limitations', array( '%list' => implode( ', ', array_map( array( __CLASS__, 'code' ), $limitations ) ) ) );
            $out .= "\n\n";

            $rows = array();
            foreach ( $module['views'] as $view )
                $rows[] = array( self::code( $module['name'] . '/' . $view['name'] ), implode( ', ', array_map( array( __CLASS__, 'code' ), $view['functions'] ) ),
                                 $view['unordered'] > 0 ? self::word( $language, 'modules.named', array( '%ordered' => $view['parameters'], '%named' => $view['unordered'] ) )
                                                        : $view['parameters'] );
            if ( count( $rows ) )
                $out .= self::table( self::word( $language, 'modules.head' ), $rows ) . "\n";
        }

        return $out;
    }

    /** The commands, cronjob parts and views whose code is a class, by kind and by the extension (or the kernel) they come from. */
    protected static function partRunnables( array $survey, $language )
    {
        $rows = array();
        foreach ( array( 'command', 'cronjob', 'view' ) as $kind )
        {
            $owners = array();
            foreach ( expRADSurvey::runnablesOf( $survey['runnables']['list'], 'kind', $kind ) as $runnable )
            {
                $owner = preg_match( '#^extension/([^/]+)/#', $runnable['path'], $m ) ? $m[1] : 'kernel';
                $owners[$owner][] = self::code( $runnable['class'] );
            }
            ksort( $owners );
            foreach ( $owners as $owner => $classes )
            {
                sort( $classes );
                $rows[] = array( self::word( $language, $kind ), self::code( $owner ), count( $classes ), implode( ', ', $classes ) );
            }
        }

        return self::table( self::word( $language, 'runnables.head' ), $rows );
    }

    /** The template operators and functions. */
    protected static function partCallables( array $survey, $language )
    {
        $out = '';
        foreach ( array( 'operator' => 'callables.operators', 'function' => 'callables.functions' ) as $kind => $title )
        {
            $rows = array();
            foreach ( $survey['callables'] as $callable )
                if ( $callable['kind'] === $kind )
                    $rows[] = array( self::code( $callable['name'] ), $callable['class'] !== '' ? self::code( $callable['class'] ) : '', self::code( $callable['from'] ) );
            sort( $rows );
            $out .= '### ' . self::word( $language, $title, array( '%count' => count( $rows ) ) ) . "\n\n" . self::table( self::word( $language, 'callables.head' ), $rows ) . "\n";
        }

        return $out;
    }

    /** The events a listener can be attached to. */
    protected static function partEvents( array $survey, $language )
    {
        $rows = array();
        foreach ( $survey['events'] as $event )
        {
            sort( $event['where'] );
            $rows[] = array( self::code( $event['event'] ), $event['kind'], implode( ', ', array_map( array( __CLASS__, 'code' ), $event['where'] ) ) );
        }

        return self::table( self::word( $language, 'events.head' ), $rows );
    }

    /** The template overrides; the same one of several siteaccesses is one row with the number of times it is there. */
    protected static function partOverrides( array $survey, $language )
    {
        $rows = array();
        foreach ( $survey['overrides'] as $override )
        {
            $row = array( self::code( $override['name'] ), self::code( $override['source'] ), self::code( $override['match'] ) );
            $key = implode( '|', $row );
            $rows[$key] = isset( $rows[$key] ) ? $rows[$key] : array_merge( $row, array( 0 ) );
            $rows[$key][3]++;
        }
        ksort( $rows );

        return self::table( self::word( $language, 'overrides.head' ), array_values( $rows ) );
    }

    /** The kernel classes an extension replaces. */
    protected static function partReplaced( array $survey, $language )
    {
        $rows = array();
        foreach ( $survey['replaced'] as $class )
            $rows[] = array( self::code( $class['class'] ), self::code( $class['path'] ), self::code( $class['kernel'] ) );

        return count( $rows ) ? self::table( self::word( $language, 'replaced.head' ), $rows ) : self::word( $language, 'none' ) . "\n";
    }

    /** The registries with their figures, and every entry that cannot work with the reason. */
    protected static function partRegistries( array $survey, $language )
    {
        $rows    = array();
        $broken  = '';
        $waiting = '';
        $setting = function ( array $registry, array $entry ) {
            return '- ' . $registry['title'] . ': ' . self::code( $registry['ini'] . ' [' . $entry['section'] . '] ' . $entry['variable'] . '=' . $entry['value'] )
                   . ' (' . self::code( $entry['origin'] ) . '), ';
        };
        foreach ( $survey['registries'] as $key => $registry )
        {
            $counts = $survey['counts'];
            $rows[] = array( $registry['title'], self::code( $registry['origin'] ), self::code( $registry['ini'] ), $counts['registry_' . $key],
                             $counts['registry_' . $key . '_settings'], $counts['registry_' . $key . '_added'],
                             $counts['registry_' . $key . '_waiting'], $counts['registry_' . $key . '_broken'] );
            foreach ( $registry['waiting'] as $entry )
                $waiting .= $setting( $registry, $entry ) . self::word( $language, 'registries.needs', array( '%class' => self::code( $entry['needs'] ) ) ) . "\n";
            foreach ( $registry['broken'] as $entry )
                $broken .= $setting( $registry, $entry ) . self::word( $language, 'broken', array( '%why' => $entry['why'] ) ) . "\n";
        }

        return self::table( self::word( $language, 'registries.head' ), $rows )
               . ( $waiting === '' ? '' : "\n" . self::word( $language, 'registries.waiting' ) . "\n\n" . $waiting )
               . ( $broken === '' ? '' : "\n" . self::word( $language, 'registries.broken' ) . "\n\n" . $broken );
    }

    /**
     * A page with what stands between the marks of one part replaced.
     *
     * @param string $page
     * @param string $part
     * @param string $text
     * @return string|false false when the page has no marks for the part
     */
    public static function replacePart( $page, $part, $text )
    {
        $start = "<!-- generated: exp:rad:survey $part (start) -->";
        $end   = "<!-- generated: exp:rad:survey $part (end) -->";
        $from  = strpos( $page, $start );
        $to    = $from === false ? false : strpos( $page, $end, $from );
        if ( $to === false )
            return false;

        return substr( $page, 0, $from + strlen( $start ) ) . "\n\n" . trim( $text ) . "\n\n" . substr( $page, $to );
    }

    /**
     * What stands between the marks of a part, or false.
     *
     * @param string $page
     * @param string $part
     * @return string|false
     */
    public static function readPart( $page, $part )
    {
        $pattern = '/<!-- generated: exp:rad:survey ' . preg_quote( $part, '/' ) . ' \(start\) -->(.*?)<!-- generated: exp:rad:survey ' . preg_quote( $part, '/' ) . ' \(end\) -->/s';

        return preg_match( $pattern, $page, $m ) ? trim( $m[1] ) : false;
    }

    /** A label of a group or figure: the language's own, or the English one. */
    protected static function label( $language, $list, $key, $english )
    {
        $labels = self::$Words[$language][$list];

        return isset( $labels[$key] ) ? $labels[$key] : $english;
    }

    /** A value as code in a table cell. */
    protected static function code( $value )
    {
        $value = str_replace( array( "\r", "\n", '|' ), array( '', ' ', '\\|' ), (string) $value );
        if ( $value === '' )
            return '';

        return strpos( $value, '`' ) === false ? "`$value`" : "`` $value ``";
    }

    /** A Markdown table. */
    protected static function table( array $head, array $rows )
    {
        $out = '| ' . implode( ' | ', $head ) . " |\n|" . str_repeat( ' --- |', count( $head ) ) . "\n";
        foreach ( $rows as $row )
            $out .= '| ' . implode( ' | ', $row ) . " |\n";

        return $out;
    }
}
}

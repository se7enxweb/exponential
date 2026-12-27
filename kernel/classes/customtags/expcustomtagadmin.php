<?php
/**
 * File containing the expCustomTagAdmin class: the logic of Setup > Custom tags (customtag/catalog, customtag/tag,
 * customtag/preview), kept apart from the views so it is tested without a database.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The catalog rows, the filters, what a switch writes and the sample text of a live preview.
 *
 * Switching a tag on or off never edits the tag's own section: it changes the enabling settings of
 * content.ini [CustomTagSettings] in one scope (a siteaccess or settings/override) through expIniEditor:
 * EnabledLibraryTags[], DisabledLibraryTags[] and ClassAttributeLibraryTags[<class>/<attribute>], and
 * LibraryTagSet / LibraryRolePolicy for the whole site. A tag that is not a library tag is never switched here.
 */
class expCustomTagAdmin
{
    /** The states the catalog filters by */
    const STATES = array( 'all', 'on', 'off', 'default', 'used', 'unused' );

    /** The site-wide modes of LibraryTagSet */
    const MODES = array( 'default', 'all', 'none' );

    /** The most characters of a search the catalog keeps */
    const SEARCH_MAX = 80;

    /** A tag id, an attribute name, a class or attribute identifier, a siteaccess */
    const NAME_PATTERN = '/^[A-Za-z0-9_\-]{1,64}$/';

    /**
     * One row of the catalog per library tag.
     *
     * @param expCustomTagRegistry $registry
     * @param array $usage tag name => count (expCustomTagUsage report 'tags'), empty when not scanned
     * @return array[] name => array( name, label, description, family, since, icon, default_set, on, trusted,
     *                 interactive, consent, inline, attributes, aliases, outputs, used )
     */
    public static function rows( expCustomTagRegistry $registry, array $usage = array() )
    {
        $offered = $registry->offeredLibraryTags();
        $aliases = array();
        foreach ( $registry->aliases() as $alias => $target )
            $aliases[$target][] = (string)$alias;
        $rows = array();
        foreach ( $registry->libraryDefinitions() as $name => $definition )
        {
            $rows[$name] = array(
                'name' => (string)$name,
                'label' => $definition->label(),
                'description' => (string)$definition->get( 'description', '' ),
                'family' => (string)$definition->get( 'family', '' ) !== '' ? (string)$definition->get( 'family' ) : 'other',
                'since' => (string)$definition->get( 'since', '' ),
                'icon' => (string)$definition->get( 'icon', '' ),
                'default_set' => (bool)$definition->get( 'in_default_set', false ),
                'on' => in_array( $name, $offered, true ),
                'trusted' => $definition->isTrusted(),
                'interactive' => $definition->isInteractive(),
                'consent' => (string)$definition->get( 'consent', '' ),
                'inline' => $definition->inline(),
                'attributes' => count( $definition->attributes() ),
                'aliases' => isset( $aliases[$name] ) ? $aliases[$name] : array(),
                'outputs' => array_values( array_unique( array_merge( array( 'web', 'email', 'print' ), (array)$definition->get( 'outputs', array() ) ) ) ),
                'used' => isset( $usage[$name] ) ? (int)$usage[$name] : 0,
            );
        }
        return $rows;
    }

    /**
     * The families of the rows with their counts, by name.
     *
     * @param array[] $rows rows()
     * @return int[] family => count
     */
    public static function families( array $rows )
    {
        $out = array();
        foreach ( $rows as $row )
            $out[$row['family']] = isset( $out[$row['family']] ) ? $out[$row['family']] + 1 : 1;
        ksort( $out );
        return $out;
    }

    /**
     * The rows that match a family, a search and a state.
     *
     * @param array[] $rows rows()
     * @param string $family '' for every family
     * @param string $search words that must all be in the id, the label, the description or an alias ('' for any)
     * @param string $state one of STATES
     * @return array[]
     */
    public static function filter( array $rows, $family = '', $search = '', $state = 'all' )
    {
        $words = preg_split( '/\s+/u', self::lower( self::cleanSearch( $search ) ), -1, PREG_SPLIT_NO_EMPTY );
        $out = array();
        foreach ( $rows as $name => $row )
        {
            if ( $family !== '' && $row['family'] !== $family )
                continue;
            if ( !self::matchesState( $row, $state ) )
                continue;
            if ( $words )
            {
                $haystack = self::lower( $row['name'] . ' ' . $row['label'] . ' ' . $row['description'] . ' ' . implode( ' ', $row['aliases'] ) );
                foreach ( $words as $word )
                {
                    if ( strpos( $haystack, $word ) === false )
                        continue 2;
                }
            }
            $out[$name] = $row;
        }
        return $out;
    }

    /**
     * @param array $row
     * @param string $state
     * @return bool
     */
    protected static function matchesState( array $row, $state )
    {
        switch ( (string)$state )
        {
            case 'on': return $row['on'];
            case 'off': return !$row['on'];
            case 'default': return $row['default_set'];
            case 'used': return $row['used'] > 0;
            case 'unused': return $row['used'] === 0;
            default: return true;
        }
    }

    /**
     * A search as the catalog keeps it: trimmed, at most SEARCH_MAX characters, letters, digits, blanks, _ and -.
     *
     * @param string $search
     * @return string
     */
    public static function cleanSearch( $search )
    {
        $search = trim( preg_replace( '/[^\p{L}\p{N}_\- ]+/u', ' ', (string)$search ) );
        $search = preg_replace( '/\s+/u', ' ', $search );
        return function_exists( 'mb_substr' ) ? mb_substr( $search, 0, self::SEARCH_MAX, 'UTF-8' ) : substr( $search, 0, self::SEARCH_MAX );
    }

    /**
     * One of the known values, else the first.
     *
     * @param string $value
     * @param string[] $known
     * @return string
     */
    public static function oneOf( $value, array $known )
    {
        return in_array( (string)$value, $known, true ) ? (string)$value : $known[0];
    }

    /**
     * @param string $name
     * @return bool whether $name may be a tag, attribute, class attribute part or siteaccess name
     */
    public static function isName( $name )
    {
        return is_string( $name ) && preg_match( self::NAME_PATTERN, $name ) === 1;
    }

    /**
     * @param string $text
     * @return string
     */
    protected static function lower( $text )
    {
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string)$text, 'UTF-8' ) : strtolower( (string)$text );
    }

    // ------------------------------------------------------------------------------------------------ switching

    /**
     * EnabledLibraryTags[] and DisabledLibraryTags[] after switching one tag on or off, so that it is offered (or not)
     * whatever the mode, with the fewest entries: a tag of the default set is switched on by taking it off the
     * disabled list, any other tag by listing it as enabled (with LibraryTagSet=all no entry is needed), and the
     * other way round for off.
     *
     * @param array $settings the registry's settings() (mode, enabled, disabled)
     * @param string $name the tag
     * @param bool $inDefaultSet InDefaultSet of the tag
     * @param bool $on
     * @return array array( 'enabled' => string[], 'disabled' => string[] )
     */
    public static function switchLists( array $settings, $name, $inDefaultSet, $on )
    {
        $mode = isset( $settings['mode'] ) ? (string)$settings['mode'] : 'default';
        $enabled = array_values( array_diff( isset( $settings['enabled'] ) ? (array)$settings['enabled'] : array(), array( $name ) ) );
        $disabled = array_values( array_diff( isset( $settings['disabled'] ) ? (array)$settings['disabled'] : array(), array( $name ) ) );
        // what the mode alone gives the tag (the compiler: none offers nothing, enabled tags are added for default
        // and all alike, disabled tags are taken out last)
        $byMode = $mode === 'all' || ( $mode !== 'none' && $inDefaultSet );
        if ( $on && !$byMode )
            $enabled[] = (string)$name;
        else if ( !$on && $byMode )
            $disabled[] = (string)$name;
        if ( $mode === 'none' && $on )
        {
            // none offers nothing, not even the enabled list: the switch cannot do it alone
            return array( 'enabled' => $enabled, 'disabled' => $disabled, 'blocked' => true );
        }
        return array( 'enabled' => $enabled, 'disabled' => $disabled, 'blocked' => false );
    }

    /**
     * ClassAttributeLibraryTags[<class>/<attribute>] after allowing or refusing one tag in one class attribute.
     * An attribute without a list is offered every tag of the site; refusing one tag in it starts its list with
     * the other tags the site offers. Allowing a tag in an attribute without a list changes nothing.
     *
     * @param array $classAttributes the registry's settings()['class_attributes'] (key => tag list)
     * @param string $key <class identifier>/<attribute identifier>
     * @param string $name
     * @param bool $on
     * @param string[] $offered the tags the site offers (offeredLibraryTags())
     * @return string[]|null the new list, null for no list (every tag)
     */
    public static function classAttributeList( array $classAttributes, $key, $name, $on, array $offered )
    {
        if ( !isset( $classAttributes[$key] ) )
        {
            if ( $on )
                return null;
            return array_values( array_diff( $offered, array( $name ) ) );
        }
        $list = array_values( array_diff( (array)$classAttributes[$key], array( $name ) ) );
        if ( $on )
            $list[] = (string)$name;
        return $list;
    }

    /**
     * Whether $key is a class attribute key, <class identifier>/<attribute identifier>.
     *
     * @param string $key
     * @return bool
     */
    public static function isClassAttributeKey( $key )
    {
        // the compiler's own pattern (expCustomTagCompiler::compile())
        return preg_match( '#^[A-Za-z0-9_]{1,64}/[A-Za-z0-9_]{1,64}$#', (string)$key ) === 1;
    }

    /**
     * Writes the switch of one tag through the INI editor and clears what read the old settings.
     *
     * @param expIniScope $scope where to write (a siteaccess or settings/override)
     * @param array $change array( 'lists' => switchLists() ) or array( 'class_attribute' => key, 'list' => list|null )
     *                      or array( 'mode' => LibraryTagSet ) or array( 'role_policy' => bool )
     * @param bool $dryRun only the diff
     * @return array array( 'ok' => bool, 'changed' => bool, 'file' => string, 'diff' => string, 'error' => string )
     */
    public static function write( expIniScope $scope, array $change, $dryRun = false )
    {
        $result = array( 'ok' => false, 'changed' => false, 'file' => '', 'diff' => '', 'error' => '' );
        try
        {
            $editor = new expIniEditor( $scope, 'content' );
            $result['file'] = $editor->relativePath();
            self::applyChange( $editor, $change );
            $result['diff'] = $editor->hasChanges() ? $editor->diff() : '';
            if ( !$editor->hasChanges() )
            {
                $result['ok'] = true;
                return $result;
            }
            $editor->save( array( 'dryRun' => (bool)$dryRun, 'create' => true, 'backupRoot' => rtrim( (string)$scope->root(), '/' ) . '/var/backup/ini' ) );
            $result['ok'] = true;
            $result['changed'] = !$dryRun;
        }
        catch ( Exception $e )
        {
            $result['error'] = $e->getMessage();
            return $result;
        }
        if ( !$dryRun )
            self::settingsChanged( $editor->path(), $scope );
        return $result;
    }

    /**
     * Applies a change to an editor of content.ini (pure apart from the editor).
     *
     * @param expIniEditor $editor
     * @param array $change see write()
     */
    public static function applyChange( expIniEditor $editor, array $change )
    {
        $block = 'CustomTagSettings';
        if ( isset( $change['lists'] ) )
        {
            foreach ( array( 'enabled' => 'EnabledLibraryTags', 'disabled' => 'DisabledLibraryTags' ) as $key => $variable )
            {
                $editor->clearArray( $block, $variable );
                foreach ( $change['lists'][$key] as $name )
                    $editor->add( $block, $variable, (string)$name );
            }
        }
        if ( isset( $change['class_attribute'] ) )
        {
            try
            {
                $editor->remove( $block, 'ClassAttributeLibraryTags', null, (string)$change['class_attribute'] );
            }
            catch ( expIniException $e )
            {
                // the file had no list for the attribute
            }
            if ( $change['list'] !== null )
                $editor->set( $block, 'ClassAttributeLibraryTags', implode( ';', $change['list'] ), (string)$change['class_attribute'] );
        }
        if ( isset( $change['mode'] ) )
            $editor->set( $block, 'LibraryTagSet', self::oneOf( $change['mode'], self::MODES ) );
        if ( isset( $change['role_policy'] ) )
            $editor->set( $block, 'LibraryRolePolicy', $change['role_policy'] ? 'enabled' : 'disabled' );
    }

    /**
     * After a write: the opcode cache of the file, the INI cache (only for a scope of this installation, never for a
     * settings root of a test) and this process's registries.
     *
     * @param string $path
     * @param expIniScope|null $scope
     */
    public static function settingsChanged( $path, $scope = null )
    {
        if ( function_exists( 'opcache_invalidate' ) )
            @opcache_invalidate( $path, true );
        $here = !$scope instanceof expIniScope || rtrim( (string)$scope->root(), '/' ) === rtrim( expIniEditor::realRoot(), '/' );
        try
        {
            if ( $here && class_exists( 'eZCache' ) && expIniEditor::isRealRoot() )
                eZCache::clearByTag( 'ini' );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeWarning( 'INI cache: ' . $e->getMessage(), __METHOD__ );
        }
        expCustomTagRegistry::resetInstances();
    }

    /**
     * The scopes a switch may write: settings/override (every siteaccess) and each known siteaccess.
     *
     * @return string[] scope name => label
     */
    public static function scopes()
    {
        $out = array( 'global' => 'settings/override' );
        foreach ( expIniEditor::knownSiteAccesses() as $siteAccess )
        {
            if ( self::isName( (string)$siteAccess ) )
                $out['siteaccess:' . $siteAccess] = (string)$siteAccess;
        }
        return $out;
    }

    /**
     * The registry of a siteaccess's content.ini ('' or 'global': this request's).
     *
     * @param string $scope a key of scopes()
     * @return expCustomTagRegistry
     */
    public static function registryFor( $scope )
    {
        if ( strpos( (string)$scope, 'siteaccess:' ) === 0 && class_exists( 'eZSiteAccess' ) )
            return expCustomTagRegistry::instance( eZSiteAccess::getIni( substr( $scope, 11 ), 'content.ini' ) );
        return expCustomTagRegistry::instance();
    }

    /**
     * The roles whose policies grant customtag/use (or every function of the module, or every module), with whether
     * they grant one tag: with LibraryRolePolicy=enabled an editor is offered a library tag only through one of them.
     * Roles are assigned in Roles and policies; this page only shows them.
     *
     * @param string $tag
     * @return array[] roleRows()
     */
    public static function rolesFor( $tag )
    {
        $db = eZDB::instance();
        // original_id: the copy of a policy that is being edited, not a policy in force
        $rows = $db->arrayQuery( "SELECT r.id AS role_id, r.name AS role, p.id AS policy_id, p.module_name, p.function_name"
                               . " FROM ezpolicy p, ezrole r WHERE p.role_id = r.id AND r.version = 0 AND p.original_id = 0"
                               . " AND ( p.module_name = '*' OR ( p.module_name = 'customtag' AND p.function_name IN ( '*', 'use' ) ) )"
                               . " ORDER BY r.name, r.id, p.id" );
        $policies = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $row['tags'] = array();
            foreach ( (array)$db->arrayQuery( "SELECT v.value FROM ezpolicy_limitation l, ezpolicy_limitation_value v"
                                            . " WHERE v.limitation_id = l.id AND l.identifier = 'Tag' AND l.policy_id = " . (int)$row['policy_id'] ) as $value )
                $row['tags'][] = (string)$value['value'];
            $policies[] = $row;
        }
        return self::roleRows( $policies, $tag );
    }

    /**
     * One row per role from its policies: a role grants the tag when one of its policies does.
     *
     * @param array[] $policies role_id, role, module_name, function_name, tags (the Tag limitation, empty for every tag)
     * @param string $tag
     * @return array[] role_id, role, function (the policies, comma separated), tags (empty for every tag), grants
     */
    public static function roleRows( array $policies, $tag )
    {
        $out = array();
        $every = array();
        foreach ( $policies as $policy )
        {
            $id = (int)$policy['role_id'];
            $function = $policy['module_name'] === '*' ? '*/*' : 'customtag/' . $policy['function_name'];
            if ( !isset( $out[$id] ) )
                $out[$id] = array( 'role_id' => $id, 'role' => (string)$policy['role'], 'function' => array(), 'tags' => array(), 'grants' => false );
            $out[$id]['function'][$function] = $function;
            $out[$id]['tags'] = array_merge( $out[$id]['tags'], $policy['tags'] );
            if ( !$policy['tags'] )
                $every[$id] = true;
            if ( !$policy['tags'] || in_array( (string)$tag, $policy['tags'], true ) )
                $out[$id]['grants'] = true;
        }
        foreach ( $out as $id => $row )
        {
            $out[$id]['function'] = implode( ', ', $row['function'] );
            $out[$id]['tags'] = isset( $every[$id] ) ? array() : array_values( array_unique( $row['tags'] ) );
        }
        return array_values( $out );
    }

    /**
     * The class attributes that store rich text (ezxmltext), as <class>/<attribute> keys with names, by key.
     *
     * @return array[] key => array( key, class, attribute )
     */
    public static function richTextAttributes()
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT c.identifier AS class_identifier, a.identifier AS attribute_identifier FROM ezcontentclass_attribute a, ezcontentclass c"
                               . " WHERE a.contentclass_id = c.id AND a.version = 0 AND c.version = 0 AND a.data_type_string = 'ezxmltext'"
                               . " ORDER BY c.identifier, a.identifier" );
        $out = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $key = $row['class_identifier'] . '/' . $row['attribute_identifier'];
            if ( self::isClassAttributeKey( $key ) )
                $out[$key] = array( 'key' => $key, 'class' => (string)$row['class_identifier'], 'attribute' => (string)$row['attribute_identifier'] );
        }
        return $out;
    }

    // ------------------------------------------------------------------------------------------------ preview

    /**
     * The style sheets of a list that exist in a design, each once, in the order of the list.
     *
     * @param array $files names below stylesheets/ (design.ini CSSFileList[], FrontendCSSFileList[])
     * @param string[] $bases the design directories (eZTemplateDesignResource::allDesignBases())
     * @return string[]
     */
    public static function existingStyleSheets( array $files, array $bases )
    {
        $out = array();
        foreach ( $files as $file )
        {
            if ( !is_string( $file ) || $file === '' || in_array( $file, $out, true ) )
                continue;
            foreach ( $bases as $base )
            {
                if ( is_file( $base . '/stylesheets/' . $file ) )
                {
                    $out[] = $file;
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * The value of each attribute for a preview: the value given when it is valid, else its sample (sampleOf()).
     *
     * @param expCustomTagDefinition $definition
     * @param array $given attribute name => value (from the preview form)
     * @return array array( 'values' => name => value, 'errors' => name => message )
     */
    public static function sampleValues( expCustomTagDefinition $definition, array $given = array() )
    {
        $values = array();
        $errors = array();
        foreach ( $definition->attributes() as $name => $attribute )
        {
            if ( isset( $given[$name] ) && is_string( $given[$name] ) && $given[$name] !== '' )
            {
                $error = $attribute->validate( $given[$name] );
                if ( $error === null )
                {
                    $values[$name] = $given[$name];
                    continue;
                }
                $errors[$name] = (string)$error;
            }
            $values[$name] = self::sampleOf( $attribute );
        }
        return array( 'values' => $values, 'errors' => $errors );
    }

    /**
     * The value of an attribute in a preview: its AttributeExample, else its default, else a sample of its type. An
     * optional address, node or image stays empty, and so does an optional attribute whose sample would not be valid.
     *
     * @param expCustomTagAttribute $attribute
     * @return string
     */
    public static function sampleOf( expCustomTagAttribute $attribute )
    {
        $candidates = array();
        if ( $attribute->example !== null )
        {
            if ( $attribute->example === '' && !$attribute->required )
                return '';
            $candidates[] = $attribute->type === 'date' && preg_match( '/^[+-]\d+ (day|week|month|year)s?$/', $attribute->example )
                ? date( 'Y-m-d', strtotime( $attribute->example ) ) : $attribute->example;
        }
        if ( $attribute->default !== null )
            $candidates[] = (string)$attribute->default;
        if ( $attribute->required || !in_array( $attribute->type, array( 'url', 'node', 'image' ), true ) )
            $candidates[] = self::sampleOfType( $attribute );
        foreach ( $candidates as $value )
        {
            if ( $value !== '' && $attribute->validate( $value ) === null )
                return $value;
        }
        return $attribute->required ? (string)end( $candidates ) : '';
    }

    /**
     * @param expCustomTagAttribute $attribute
     * @return string
     */
    protected static function sampleOfType( expCustomTagAttribute $attribute )
    {
        switch ( $attribute->type )
        {
            case 'number': return $attribute->min !== null ? (string)$attribute->min : '1';
            case 'url': return 'https://www.example.org/';
            case 'color': $tokens = expCustomTagAttribute::colorTokens(); return $tokens ? (string)$tokens[0] : 'accent';
            case 'node': case 'image': return (string)expCustomTagSample::NODE_ID;
            case 'select': return $attribute->options ? (string)$attribute->options[0] : '';
            case 'boolean': return 'true';
            case 'date': return date( 'Y-m-d' );
            default: return $attribute->label !== '' ? $attribute->label : ucfirst( str_replace( '_', ' ', $attribute->name ) );
        }
    }

    /**
     * The stored XML of a text with the tag in it, as an editor would store it.
     *
     * @param expCustomTagDefinition $definition
     * @param array $values attribute name => value (sampleValues())
     * @param string $text the text inside the tag
     * @return string
     */
    public static function sampleXml( expCustomTagDefinition $definition, array $values, $text = '' )
    {
        $attributes = '';
        foreach ( $values as $name => $value )
        {
            if ( self::isName( (string)$name ) )
                $attributes .= ' custom:' . $name . '="' . htmlspecialchars( (string)$value, ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '"';
        }
        $text = trim( (string)$text ) !== '' ? (string)$text : $definition->label();
        $escaped = htmlspecialchars( $text, ENT_NOQUOTES | ENT_XML1, 'UTF-8' );
        $contains = (string)$definition->get( 'contains', '' );
        if ( $definition->inline() || $contains === 'text' || $contains === 'inline' )
            $inside = $escaped;
        else if ( $contains === 'none' )
            $inside = '';
        else
            $inside = '<paragraph>' . $escaped . '</paragraph>';
        $tag = '<custom name="' . htmlspecialchars( $definition->name(), ENT_QUOTES | ENT_XML1, 'UTF-8' ) . '"' . $attributes . '>' . $inside . '</custom>';
        $body = $definition->inline() ? '<paragraph>' . $tag . '</paragraph>' : '<paragraph>' . $tag . '</paragraph>';
        return '<?xml version="1.0" encoding="utf-8"?>'
             . '<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/"'
             . ' xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">' . $body . '</section>';
    }

    /**
     * The HTML of a sample text in one output, with this request's templates and the samples of expCustomTagSample.
     *
     * @param string $xml sampleXml()
     * @param string $context web, email, print, feed or api
     * @return string
     */
    public static function render( $xml, $context = 'web' )
    {
        return (string)expCustomTagSample::run( function () use ( $xml, $context ) {
            return expCustomTagContext::run( $context, function () use ( $xml ) {
                $handler = new eZXHTMLXMLOutput( $xml, false );
                return (string)$handler->outputText();
            } );
        } );
    }
}

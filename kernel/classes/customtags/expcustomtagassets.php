<?php
/**
 * The scripts and style sheets of library custom tags, linked on demand: only a text that renders a tag links that
 * tag's files, once per text. Scripts are vanilla JavaScript (no jQuery), linked as <script type="module">, which a
 * browser runs once per address however often it is linked, and deferred. The files are design files
 * (javascript/<path>, stylesheets/<path>) and go through the ezjscore packer when it is installed, so they are
 * packed, cached and found in every active design like any other design file.
 *
 * Every library tag also links the shared tag style sheet (content.ini [CustomTagSettings] SharedStyleSheets[],
 * stylesheets/customtags.css), which takes its colors from the design's tokens.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagAssets
{
    /** @var array path => URL, the URLs worked out in this process */
    protected static $urls = array();

    /**
     * The <script> and <link> elements for the files of $definition that $emitted does not have yet.
     *
     * @param expCustomTagDefinition $definition
     * @param string $context the output context; only web links files
     * @param array $emitted the files linked so far in this text (updated)
     * @return string HTML, '' when nothing is to be linked
     */
    public static function html( expCustomTagDefinition $definition, $context, array &$emitted )
    {
        if ( !expCustomTagContext::linksAssets( $context ) )
            return '';
        $html = '';
        foreach ( array_merge( self::sharedStyleSheets(), $definition->get( 'stylesheets', array() ) ) as $path )
        {
            if ( isset( $emitted['css:' . $path] ) )
                continue;
            $emitted['css:' . $path] = true;
            $url = self::url( $path, 'css' );
            if ( $url !== '' )
                $html .= '<link rel="stylesheet" href="' . expCustomTagEscaper::html( $url ) . '" />';
        }
        foreach ( $definition->get( 'javascript', array() ) as $path )
        {
            if ( isset( $emitted['js:' . $path] ) )
                continue;
            $emitted['js:' . $path] = true;
            $url = self::url( $path, 'js' );
            if ( $url !== '' )
                $html .= '<script type="module" src="' . expCustomTagEscaper::html( $url ) . '"></script>';
        }
        return $html;
    }

    /**
     * The address of a design file: packed by ezjscore when it is installed, the design file otherwise.
     *
     * @param string $path relative to javascript/ or stylesheets/ of a design
     * @param string $type js or css
     * @return string '' when no active design has the file
     */
    public static function url( $path, $type )
    {
        // per siteaccess: a long-running worker serves several, each with its own designs
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '';
        $key = $access . ':' . $type . ':' . $path;
        if ( isset( self::$urls[$key] ) )
            return self::$urls[$key];
        $url = '';
        if ( class_exists( 'ezjscPacker' ) )
        {
            $level = self::packLevel();
            $files = $type === 'js' ? ezjscPacker::buildJavascriptFiles( array( $path ), $level ) : ezjscPacker::buildStylesheetFiles( array( $path ), $level );
            $url = $files ? (string)reset( $files ) : '';
        }
        else if ( class_exists( 'eZTemplateDesignResource' ) )
        {
            $tried = array();
            $match = eZTemplateDesignResource::fileMatch( eZTemplateDesignResource::allDesignBases(), '',
                                                          ( $type === 'js' ? 'javascript/' : 'stylesheets/' ) . $path, $tried );
            if ( $match !== false )
                $url = rtrim( (string)eZSys::wwwDir(), '/' ) . '/' . $match['path'];
        }
        return self::$urls[$key] = $url;
    }

    /**
     * Forgets the worked out addresses (after a deploy in a long-running process, and in tests).
     */
    public static function reset()
    {
        self::$urls = array();
    }

    /**
     * @return string[] content.ini [CustomTagSettings] SharedStyleSheets[]
     */
    public static function sharedStyleSheets()
    {
        if ( !class_exists( 'eZINI' ) )
            return array();
        $ini = eZINI::instance( 'content.ini' );
        if ( !$ini->hasVariable( 'CustomTagSettings', 'SharedStyleSheets' ) )
            return array();
        return array_values( array_filter( expCustomTagCompiler::stringList( $ini->variable( 'CustomTagSettings', 'SharedStyleSheets' ) ),
                                           function ( $path ) { return (bool)preg_match( '#^[A-Za-z0-9_][A-Za-z0-9_./-]*\.css$#', $path ) && strpos( $path, '..' ) === false; } ) );
    }

    /**
     * @return int content.ini [CustomTagSettings] AssetPackLevel (0-3), 2 by default
     */
    protected static function packLevel()
    {
        $ini = eZINI::instance( 'content.ini' );
        $level = $ini->hasVariable( 'CustomTagSettings', 'AssetPackLevel' ) ? (int)$ini->variable( 'CustomTagSettings', 'AssetPackLevel' ) : 2;
        return max( 0, min( 3, $level ) );
    }
}

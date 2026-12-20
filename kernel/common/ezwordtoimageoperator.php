<?php
/**
 * File containing the eZWordtoimageoperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZWordToImageOperator ezwordtoimageoperator.php
  \brief The class eZWordToImageOperator does

*/
class eZWordToImageOperator
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->Operators = array( "wordtoimage",
                                  "mimetype_icon", "class_icon", "classgroup_icon", "action_icon", "icon",
                                  "flag_icon", "icon_info" );
        $this->IconInfo = array();
    }

    /**
     * The icon size an icon operator uses: the size the template asked for, else the Size of the icon type's group
     * (MimeIcons, ClassIcons, ...), else [IconSettings] Size.
     *
     * @param eZINI $ini icon.ini
     * @param string $configGroup the icon type's group
     * @param string|null $requestedSize the operator's first parameter, null when the template gave none
     * @return string
     */
    static function sizeName( $ini, $configGroup, $requestedSize = null )
    {
        if ( $requestedSize !== null )
            return $requestedSize;
        if ( $ini->hasVariable( $configGroup, 'Size' ) )
            return $ini->variable( $configGroup, 'Size' );
        return $ini->variable( 'IconSettings', 'Size' );
    }

    /**
     * The icon themes to search for an icon of a type, in order: the current theme, then every
     * AdditionalThemeList[] theme, then StandardTheme (icon.ini [IconSettings]).
     *
     * The current theme is the type's own Theme ([<Type>Icons] Theme), else the theme of the design that is the
     * SiteDesign (DesignTheme[<design>]), else Theme. When the design's theme replaces Theme, Theme follows it as the
     * first fallback, so a key the design's theme does not map keeps the icon it had.
     *
     * @param eZINI $ini icon.ini
     * @param string $configGroup the type's group, e.g. ClassIcons
     * @return array of string
     */
    static function themeList( $ini, $configGroup )
    {
        $theme = $ini->variable( 'IconSettings', 'Theme' );
        $themes = array();

        $designTheme = self::designTheme( $ini );
        if ( $designTheme !== false && $designTheme !== $theme )
        {
            $themes[] = $theme;
            $theme = $designTheme;
        }

        // Check if the specific icon type has a theme setting
        if ( $ini->hasVariable( $configGroup, 'Theme' ) )
        {
            $theme = $ini->variable( $configGroup, 'Theme' );
        }

        $additionalThemes = $ini->hasVariable( 'IconSettings', 'AdditionalThemeList' ) ? $ini->variable( 'IconSettings', 'AdditionalThemeList' ) : array();
        if ( !is_array( $additionalThemes ) )
            $additionalThemes = array();
        $themes = array_merge( array( $theme ), $themes, $additionalThemes );

        $standardTheme = $ini->hasVariable( 'IconSettings', 'StandardTheme' ) ? $ini->variable( 'IconSettings', 'StandardTheme' ) : false;
        if ( $standardTheme )
            $themes[] = $standardTheme;

        return array_values( array_unique( $themes ) );
    }

    /**
     * The icon theme of the current design: icon.ini [IconSettings] DesignTheme[<design>] for the SiteDesign of
     * site.ini [DesignSettings], or false when the design has none or an empty one.
     *
     * @param eZINI $ini icon.ini
     * @return string|false
     */
    static function designTheme( $ini )
    {
        $siteINI = eZINI::instance();
        if ( !$ini->hasVariable( 'IconSettings', 'DesignTheme' ) || !$siteINI->hasVariable( 'DesignSettings', 'SiteDesign' ) )
            return false;

        $designThemes = $ini->variable( 'IconSettings', 'DesignTheme' );
        $design = $siteINI->variable( 'DesignSettings', 'SiteDesign' );
        if ( !is_array( $designThemes ) || !isset( $designThemes[$design] ) || $designThemes[$design] === '' )
            return false;

        return $designThemes[$design];
    }

    /**
     * The directory the icon repositories (share/icons, extension/<name>/icons) are looked up in: the site's
     * directory (eZSys::siteDir()) when it is one, else the current directory, the legacy root. Under a Symfony
     * front controller (the Legacy Bridge's web/app.php or public/index.php) SCRIPT_FILENAME does not end in the
     * legacy index.php, so siteDir() is "<web dir>/app.php/", which is no directory: every theme was skipped, each
     * icon answered "Missing icon file" and its <img> pointed at <theme>/<size name>/mimetypes/empty.png, a 404.
     *
     * @return string
     */
    static function iconRootDirectory()
    {
        $siteDir = (string)eZSys::siteDir();
        return ( $siteDir !== '' && is_dir( $siteDir ) ) ? $siteDir : '';
    }

    /*!
      Returns the template operators.
    */
    function operatorList()
    {
        return $this->Operators;
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement )
    {
        switch ( $operatorName )
        {
            case "wordtoimage":
            {
                $ini = eZINI::instance("wordtoimage.ini");
                $iconRoot = $ini->variable( 'WordToImageSettings', 'IconRoot' );

                $replaceText = $ini->variable( 'WordToImageSettings', 'ReplaceText' );
                $replaceIcon = $ini->variable( 'WordToImageSettings', 'ReplaceIcon' );

                $wwwDirPrefix = "";
                if ( strlen( (string)eZSys::wwwDir() ) > 0 )
                    $wwwDirPrefix = eZSys::wwwDir() . "/";
                foreach( $replaceIcon as $icon )
                {
                    // Issue 015718, constructing alt text from icon name
                    $aReplaceIconName = explode( '.', $icon );
                    $altText = htmlspecialchars( $aReplaceIconName[0], ENT_COMPAT, 'UTF-8' );
                    $icons[] = '<img src="' . htmlspecialchars( $wwwDirPrefix . $iconRoot .'/' . $icon, ENT_COMPAT, 'UTF-8' ) . '" alt="'.$altText.'"/>';
                }

                $operatorValue = str_replace( $replaceText, $icons, $operatorValue );
            } break;

            // icon_info( <type> ) => array() containing:
            // - repository - Repository path
            // - theme - Theme name
            // - theme_path - Theme path
            // - size_path_list - Associative array of size paths
            // - size_info_list - Associative array of size info (width and height)
            // - icons - Array of icon files, relative to theme and size path
            // - default - Default icon file, relative to theme and size path
            case 'icon_info':
            {
                if ( !isset( $operatorParameters[0] ) )
                {
                    $tpl->missingParameter( $operatorName, 'type' );
                    return;
                }
                $type = $tpl->elementValue( $operatorParameters[0], $rootNamespace, $currentNamespace );

                $ini = eZINI::instance( 'icon.ini' );
                $groups = array( 'mimetype' => 'MimeIcons',
                                 'class' => 'ClassIcons',
                                 'classgroup' => 'ClassGroupIcons',
                                 'action' => 'ActionIcons',
                                 'icon' => 'Icons' );
                if ( !isset( $groups[$type] ) )
                {
                    $tpl->warning( $operatorName, "Unknown icon type '$type'" );
                    return;
                }

                // Check if we have it cached. The key holds the theme list, which follows the design
                // (DesignTheme[]), so a persistent worker or a design switch never reuses the info of another theme.
                $availableThemes = self::themeList( $ini, $groups[$type] );
                $cacheKey = $type . '|' . implode( ',', $availableThemes );
                if ( isset( $this->IconInfo[$cacheKey] ) )
                {
                    $operatorValue = $this->IconInfo[$cacheKey];
                    return;
                }

                $defaultRepository = $ini->variable( 'IconSettings', 'Repository' );
                $extensions = $ini->hasVariable( 'ExtensionSettings', 'IconExtensions' ) ? $ini->variable( 'ExtensionSettings', 'IconExtensions' ) : array();

                $configGroup = $groups[$type];
                $mapNames = array( 'mimetype' => 'MimeMap',
                                   'class' => 'ClassMap',
                                   'classgroup' => 'ClassGroupMap',
                                   'action' => 'ActionMap',
                                   'icon' => 'IconMap' );
                $mapName = $mapNames[$type];

                // Build the list of repositories to search
                $siteDir = self::iconRootDirectory();
                if ( !is_array( $extensions ) )
                    $extensions = array();
                $matches = array_merge( array( $defaultRepository ), eZExtension::expandedPathList( $extensions, 'icons' ) );

                $iconInfo = false;
                foreach ( $availableThemes as $theme )
                {
                    foreach ( $matches as $repository )
                    {
                        $themePath = $repository . '/' . $theme;
                        if ( !is_dir( $siteDir . $themePath ) )
                            continue;

                        $themeRepositoryINI = eZINI::instance( 'icon.ini', $themePath );

                        $sizes = $themeRepositoryINI->variable( 'IconSettings', 'Sizes' );
                        if ( !is_array( $sizes ) )
                            $sizes = array();
                        if ( $ini->hasVariable( 'IconSettings', 'Sizes' ) )
                        {
                            $sizes = array_merge( $sizes,
                                                  $ini->variable( 'IconSettings', 'Sizes' ) );
                        }

                        $sizePathList = array();
                        $sizeInfoList = array();

                        if ( is_array( $sizes ) )
                        {
                            foreach ( $sizes as $key => $size )
                            {
                                $pathDivider = strpos( $size, ';' );
                                if ( $pathDivider !== false )
                                {
                                    $sizePath = substr( $size, $pathDivider + 1 );
                                    $size = substr( $size, 0, $pathDivider );
                                }
                                else
                                {
                                    $sizePath = $size;
                                }

                                $width = false;
                                $height = false;
                                $xDivider = strpos( $size, 'x' );
                                if ( $xDivider !== false )
                                {
                                    $width = (int)substr( $size, 0, $xDivider );
                                    $height = (int)substr( $size, $xDivider + 1 );
                                }
                                $sizePathList[$key] = $sizePath;
                                $sizeInfoList[$key] = array( $width, $height );
                            }
                        }

                        $map = array();

                        // Load mapping from theme
                        if ( $themeRepositoryINI->hasVariable( $configGroup, $mapName ) )
                        {
                            $map = array_merge( $map,
                                                $themeRepositoryINI->variable( $configGroup, $mapName ) );
                        }
                        // Load override mappings if they exist
                        if ( $ini->hasVariable( $configGroup, $mapName ) )
                        {
                            $map = array_merge( $map,
                                                $ini->variable( $configGroup, $mapName ) );
                        }
                        // A mapping names a file of the theme it was written for: an extension's
                        // ClassMap[]=filesystems/folder.png is a crystal path, and the theme's icon.ini is read with the
                        // overrides of every extension too. One this theme does not have is left out, so the theme's
                        // Default is used instead of an address that is not there (the content tree builds its icon
                        // URLs from this map). Checked once per theme list; the answer is kept below.
                        // The theme's own mapping of that key, from its icon.ini alone, takes the place of the
                        // override when the theme has its file, so a class the theme maps keeps its icon.
                        if ( $sizePathList )
                        {
                            $sizePaths = array_unique( $sizePathList );
                            foreach ( $map as $key => $file )
                            {
                                if ( self::themeHasFile( $siteDir . $themePath, $sizePaths, $file ) )
                                    continue;
                                $own = self::themeOwnMap( $themePath, $configGroup, $mapName );
                                if ( isset( $own[$key] ) && self::themeHasFile( $siteDir . $themePath, $sizePaths, $own[$key] ) )
                                    $map[$key] = $own[$key];
                                else
                                    unset( $map[$key] );
                            }
                        }

                        $default = false;
                        if ( $themeRepositoryINI->hasVariable( $configGroup, 'Default' ) )
                            $default = $themeRepositoryINI->variable( $configGroup, 'Default' );
                        if ( $ini->hasVariable( $configGroup, 'Default' ) )
                            $default = $ini->variable( $configGroup, 'Default' );

                        $iconInfo = array( 'repository' => $repository,
                                           'theme' => $theme,
                                           'theme_path' => $themePath,
                                           'size_path_list' => $sizePathList,
                                           'size_info_list' => $sizeInfoList,
                                           'icons' => $map,
                                           'default' => $default );

                        break 2;
                    }
                }

                // Fallback to the default repository / first theme if no theme dir found
                if ( $iconInfo === false )
                {
                    $theme = reset( $availableThemes );
                    $repository = reset( $matches );
                    $themePath = $repository . '/' . $theme;
                    $themeRepositoryINI = eZINI::instance( 'icon.ini', $themePath );

                    $sizes = $themeRepositoryINI->variable( 'IconSettings', 'Sizes' );
                    if ( !is_array( $sizes ) )
                        $sizes = array();
                    if ( $ini->hasVariable( 'IconSettings', 'Sizes' ) )
                    {
                        $sizes = array_merge( $sizes,
                                              $ini->variable( 'IconSettings', 'Sizes' ) );
                    }

                    $sizePathList = array();
                    $sizeInfoList = array();

                    if ( is_array( $sizes ) )
                    {
                        foreach ( $sizes as $key => $size )
                        {
                            $pathDivider = strpos( $size, ';' );
                            if ( $pathDivider !== false )
                            {
                                $sizePath = substr( $size, $pathDivider + 1 );
                                $size = substr( $size, 0, $pathDivider );
                            }
                            else
                            {
                                $sizePath = $size;
                            }

                            $width = false;
                            $height = false;
                            $xDivider = strpos( $size, 'x' );
                            if ( $xDivider !== false )
                            {
                                $width = (int)substr( $size, 0, $xDivider );
                                $height = (int)substr( $size, $xDivider + 1 );
                            }
                            $sizePathList[$key] = $sizePath;
                            $sizeInfoList[$key] = array( $width, $height );
                        }
                    }

                    $map = array();

                    if ( $themeRepositoryINI->hasVariable( $configGroup, $mapName ) )
                    {
                        $map = array_merge( $map,
                                            $themeRepositoryINI->variable( $configGroup, $mapName ) );
                    }
                    if ( $ini->hasVariable( $configGroup, $mapName ) )
                    {
                        $map = array_merge( $map,
                                            $ini->variable( $configGroup, $mapName ) );
                    }

                    $default = false;
                    if ( $themeRepositoryINI->hasVariable( $configGroup, 'Default' ) )
                        $default = $themeRepositoryINI->variable( $configGroup, 'Default' );
                    if ( $ini->hasVariable( $configGroup, 'Default' ) )
                        $default = $ini->variable( $configGroup, 'Default' );

                    $iconInfo = array( 'repository' => $repository,
                                       'theme' => $theme,
                                       'theme_path' => $themePath,
                                       'size_path_list' => $sizePathList,
                                       'size_info_list' => $sizeInfoList,
                                       'icons' => $map,
                                       'default' => $default );
                }

                $this->IconInfo[$cacheKey] = $iconInfo;
                $operatorValue = $iconInfo;
            } break;

            case 'flag_icon':
            {
                $ini = eZINI::instance( 'icon.ini' );
                $defaultRepository = $ini->variable( 'FlagIcons', 'Repository' );
                $theme = $ini->variable( 'FlagIcons', 'Theme' );
                $extensions = $ini->hasVariable( 'ExtensionSettings', 'IconExtensions' ) ? $ini->variable( 'ExtensionSettings', 'IconExtensions' ) : array();

                if ( !is_array( $extensions ) )
                    $extensions = array();

                $siteDir = self::iconRootDirectory();

                $matches = eZExtension::expandedPathList( $extensions, 'icons' );
                $matches[] = $defaultRepository;

                $iconPath = false;
                $fallbackIconPath = false;
                foreach ( $matches as $repository )
                {
                    if ( !is_dir( $siteDir . $repository . '/' . $theme ) )
                        continue;

                    // Load icon settings from the theme
                    $themeINI = eZINI::instance( 'icon.ini', $repository . '/' . $theme );

                    $iconFormat = $themeINI->variable( 'FlagIcons', 'IconFormat' );
                    if ( $ini->hasVariable( 'FlagIcons', 'IconFormat' ) )
                    {
                        $iconFormat = $ini->variable( 'FlagIcons', 'IconFormat' );
                    }

                    $icon = $operatorValue . '.' . $iconFormat;
                    $candidateIconPath = $repository . '/' . $theme . '/' . $icon;

                    if ( is_readable( $siteDir . $candidateIconPath ) )
                    {
                        $iconPath = $candidateIconPath;
                        break;
                    }

                    $defaultIcon = $themeINI->variable( 'FlagIcons', 'DefaultIcon' );
                    $candidateIconPath = $repository . '/' . $theme . '/' . $defaultIcon . '.' . $iconFormat;
                    if ( $fallbackIconPath === false && is_readable( $siteDir . $candidateIconPath ) )
                    {
                        $fallbackIconPath = $candidateIconPath;
                    }
                }

                if ( $iconPath === false && $fallbackIconPath !== false )
                {
                    $iconPath = $fallbackIconPath;
                }

                if ( $iconPath === false )
                {
                    $iconPath = $defaultRepository . '/' . $theme . '/' . $operatorValue . '.gif';
                }

                if ( strlen( (string)eZSys::wwwDir() ) > 0 )
                    $wwwDirPrefix = htmlspecialchars( eZSys::wwwDir(), ENT_COMPAT, 'UTF-8' ) . '/';
                else
                    $wwwDirPrefix = '/';
                $operatorValue = $wwwDirPrefix . $iconPath;
            } break;

            case 'mimetype_icon':
            case 'class_icon':
            case 'classgroup_icon':
            case 'action_icon':
            case 'icon':
            {
                // Determine whether we should return only the image URI instead of the whole HTML code.
                if ( isset( $operatorParameters[2] ) )
                    $returnURIOnly = $tpl->elementValue( $operatorParameters[2], $rootNamespace, $currentNamespace );
                else
                    $returnURIOnly = false;

                $ini = eZINI::instance( 'icon.ini' );
                $defaultRepository = $ini->variable( 'IconSettings', 'Repository' );
                $standardTheme = $ini->hasVariable( 'IconSettings', 'StandardTheme' ) ? $ini->variable( 'IconSettings', 'StandardTheme' ) : false;
                $extensions = $ini->hasVariable( 'ExtensionSettings', 'IconExtensions' ) ? $ini->variable( 'ExtensionSettings', 'IconExtensions' ) : array();

                if ( !is_array( $extensions ) )
                    $extensions = array();

                $siteDir = self::iconRootDirectory();

                $groups = array( 'mimetype_icon' => 'MimeIcons',
                                 'class_icon' => 'ClassIcons',
                                 'classgroup_icon' => 'ClassGroupIcons',
                                 'action_icon' => 'ActionIcons',
                                 'icon' => 'Icons' );
                $configGroup = $groups[$operatorName];

                // Build the list of themes to search
                $availableThemes = self::themeList( $ini, $configGroup );

                // Build the list of repositories to search
                $matches = eZExtension::expandedPathList( $extensions, 'icons' );
                $matches[] = $defaultRepository;

                $sizeName = self::sizeName( $ini, $configGroup,
                    isset( $operatorParameters[0] ) ? $tpl->elementValue( $operatorParameters[0], $rootNamespace, $currentNamespace ) : null );

                if ( isset( $operatorParameters[1] ) )
                {
                    $altText = $tpl->elementValue( $operatorParameters[1], $rootNamespace, $currentNamespace );
                }
                else
                {
                    $altText = $operatorValue;
                }

                // Default values in case no icon file is found
                $repository = $defaultRepository;
                $theme = reset( $availableThemes );
                $sizePath = $sizeName;
                $icon = 'mimetypes/empty.png';
                $width = false;
                $height = false;

                $iconFileAvailable = false;
                $fallbackIconField = false;
                foreach ( $availableThemes as $theme )
                {
                    foreach ( $matches as $repository )
                    {
                        if ( !is_dir( $siteDir . $repository . '/' . $theme ) )
                            continue;

                        // Load icon settings from the theme
                        $themeINI = eZINI::instance( 'icon.ini', $repository . '/' . $theme );

                        $sizes = $themeINI->variable( 'IconSettings', 'Sizes' );
                        if ( !is_array( $sizes ) )
                            $sizes = array();
                        if ( $ini->hasVariable( 'IconSettings', 'Sizes' ) )
                        {
                            $sizes = array_merge( $sizes,
                                                  $ini->variable( 'IconSettings', 'Sizes' ) );
                        }

                        if ( isset( $sizes[$sizeName] ) )
                        {
                            $size = $sizes[$sizeName];
                        }
                        else
                        {
                            $size = reset( $sizes );
                        }

                        $pathDivider = strpos( $size, ';' );
                        if ( $pathDivider !== false )
                        {
                            $sizePath = substr( $size, $pathDivider + 1 );
                            $size = substr( $size, 0, $pathDivider );
                        }
                        else
                        {
                            $sizePath = $size;
                        }

                        $width = false;
                        $height = false;
                        $xDivider = strpos( $size, 'x' );
                        if ( $xDivider !== false )
                        {
                            $width = (int)substr( $size, 0, $xDivider );
                            $height = (int)substr( $size, $xDivider + 1 );
                        }

                        $themePath = $repository . '/' . $theme;
                        if ( $operatorName == 'mimetype_icon' )
                        {
                            $icon = $this->iconGroupMapping( $ini, $themeINI,
                                                             'MimeIcons', 'MimeMap',
                                                             strtolower( $operatorValue ), $siteDir, $themePath, $sizePath );
                        }
                        else if ( $operatorName == 'class_icon' )
                        {
                            $icon = $this->iconDirectMapping( $ini, $themeINI,
                                                              'ClassIcons', 'ClassMap',
                                                              strtolower( $operatorValue ), $siteDir, $themePath, $sizePath );
                        }
                        else if ( $operatorName == 'classgroup_icon' )
                        {
                            $icon = $this->iconDirectMapping( $ini, $themeINI,
                                                              'ClassGroupIcons', 'ClassGroupMap',
                                                              strtolower( $operatorValue ), $siteDir, $themePath, $sizePath );
                        }
                        else if ( $operatorName == 'action_icon' )
                        {
                            $icon = $this->iconDirectMapping( $ini, $themeINI,
                                                              'ActionIcons', 'ActionMap',
                                                              strtolower( $operatorValue ), $siteDir, $themePath, $sizePath );
                        }
                        else if ( $operatorName == 'icon' )
                        {
                            $icon = $this->iconDirectMapping( $ini, $themeINI,
                                                              'Icons', 'IconMap',
                                                              strtolower( $operatorValue ), $siteDir, $themePath, $sizePath );
                        }

                        $filesystemIconPath = $siteDir . $repository . '/' . $theme . '/' . $sizePath . '/' . $icon;

                        $iconField = array( 'repository' => $repository,
                                            'theme' => $theme,
                                            'sizePath' => $sizePath,
                                            'icon' => $icon,
                                            'width' => $width,
                                            'height' => $height );

                        $themeDefault = $themeINI->hasVariable( $configGroup, 'Default' ) ? $themeINI->variable( $configGroup, 'Default' ) : false;
                        $iniDefault = $ini->hasVariable( $configGroup, 'Default' ) ? $ini->variable( $configGroup, 'Default' ) : false;
                        $isDefaultIcon = ( $themeDefault !== false && $icon == $themeDefault ) ||
                                         ( $iniDefault !== false && $icon == $iniDefault );

                        if ( is_file( $filesystemIconPath ) && !$isDefaultIcon )
                        {
                            $iconFileAvailable = true;
                            break;
                        }
                        else if ( $fallbackIconField === false && is_file( $filesystemIconPath ) && $isDefaultIcon )
                        {
                            $fallbackIconField = $iconField;
                        }
                    }

                    if ( $iconFileAvailable )
                    {
                        break;
                    }
                    else if ( $fallbackIconField !== false )
                    {
                        $repository = $fallbackIconField['repository'];
                        $theme = $fallbackIconField['theme'];
                        $sizePath = $fallbackIconField['sizePath'];
                        $icon = $fallbackIconField['icon'];
                        $width = $fallbackIconField['width'];
                        $height = $fallbackIconField['height'];
                    }
                    else
                    {
                        if ( $theme == $standardTheme && $repository == $defaultRepository )
                        {
                            eZDebug::writeError( "Missing icon file for '$operatorValue' with size '$sizeName'", "eZWordToImageOperator, case '$operatorName'" );
                        }
                    }
                }

                $iconPath = '/' . $repository . '/' . $theme;
                $iconPath .= '/' . $sizePath;
                $iconPath .= '/' . $icon;

                $wwwDirPrefix = "";
                if ( strlen( (string)eZSys::wwwDir() ) > 0 )
                    $wwwDirPrefix = eZSys::wwwDir();
                $sizeText = '';
                if ( $width !== false and $height !== false )
                {
                    $sizeText = ' width="' . $width . '" height="' . $height . '"';
                }

                // The class will be detected by ezpngfix.js, which will force alpha blending in IE.
                if ( ( !isset( $sizeName ) || $sizeName == 'normal' || $sizeName == 'original' ) && strstr( strtolower( $iconPath ), ".png" ) )
                {
                    $class = 'class="transparent-png-icon" ';
                }
                else
                {
                    $class = '';
                }

                if ( $returnURIOnly )
                    $operatorValue = $wwwDirPrefix . $iconPath;
                else
                    $operatorValue = '<img ' . $class . 'src="' . htmlspecialchars( $wwwDirPrefix . $iconPath, ENT_COMPAT, 'UTF-8' ) . '"' . $sizeText . ' alt="' .  htmlspecialchars( $altText, ENT_COMPAT, 'UTF-8' ) . '" title="' . htmlspecialchars( $altText, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) . '" />';
            } break;

            default:
            {
                eZDebug::writeError( "Unknown operator: $operatorName", "ezwordtoimageoperator.php" );
            }

        }

    }

    /*!
     \private
     Tries to find icon file by considering \a $matchItem as a single value.

     It will first try to match the whole \a $matchItem value in the mapping table.

     \return The relative path to the icon file.

     Example
     \code
     $icon = $this->iconDirectMapping( $ini, $themeINI, 'ClassIcons', 'ClassMap', 'Folder' );
     \endcode

     \sa iconGroupMapping
    */
    function iconDirectMapping( &$ini, &$themeINI, $iniGroup, $mapName, $matchItem, $siteDir = false, $themePath = false, $sizePath = false )
    {
        $map = array();

        // Load mapping from theme
        if ( $themeINI->hasVariable( $iniGroup, $mapName ) )
        {
            $map = array_merge( $map,
                                $themeINI->variable( $iniGroup, $mapName ) );
        }
        // Load override mappings if they exist
        if ( $ini->hasVariable( $iniGroup, $mapName ) )
        {
            $map = array_merge( $map,
                                $ini->variable( $iniGroup, $mapName ) );
        }

        $icon = false;
        if ( isset( $map[$matchItem] ) )
        {
            $icon = $map[$matchItem];
            $icon = self::themeOwnIcon( $icon, $siteDir, $themePath, $sizePath, $iniGroup, $mapName, array( $matchItem ) );
        }
        if ( $icon === false )
        {
            if ( $themeINI->hasVariable( $iniGroup, 'Default' ) )
                $icon = $themeINI->variable( $iniGroup, 'Default' );
            if ( $ini->hasVariable( $iniGroup, 'Default' ) )
                $icon = $ini->variable( $iniGroup, 'Default' );
        }
        return $icon;
    }

    /*!
     \private
     Tries to find icon file by considering \a $matchItem as a group,
     split into two parts and separated by a slash.

     It will first try to match the whole \a $matchItem value and then
     the group name.

     \return The relative path to the icon file.

     Example
     \code
     $icon = $this->iconGroupMapping( $ini, $themeINI, 'MimeIcons', 'MimeMap', 'image/jpeg' );
     \endcode

     \sa iconDirectMapping
    */
    function iconGroupMapping( &$ini, &$themeINI, $iniGroup, $mapName, $matchItem, $siteDir = false, $themePath = false, $sizePath = false )
    {
        $map = array();

        // Load mapping from theme
        if ( $themeINI->hasVariable( $iniGroup, $mapName ) )
        {
            $map = array_merge( $map,
                                $themeINI->variable( $iniGroup, $mapName ) );
        }
        // Load override mappings if they exist
        if ( $ini->hasVariable( $iniGroup, $mapName ) )
        {
            $map = array_merge( $map,
                                $ini->variable( $iniGroup, $mapName ) );
        }

        $icon = false;
        // See if we have a match for the whole match item
        if ( isset( $map[$matchItem] ) )
        {
            $icon = $map[$matchItem];
        }
        else
        {
            // If not we have to check the group (first part)
            $pos = strpos( $matchItem, '/' );
            if ( $pos !== false )
            {
                $mimeGroup = substr( $matchItem, 0, $pos );
                if ( isset( $map[$mimeGroup] ) )
                {
                    $icon = $map[$mimeGroup];
                }
            }
        }
        if ( $icon !== false )
        {
            $keys = array( $matchItem );
            $pos = strpos( $matchItem, '/' );
            if ( $pos !== false )
                $keys[] = substr( $matchItem, 0, $pos );
            $icon = self::themeOwnIcon( $icon, $siteDir, $themePath, $sizePath, $iniGroup, $mapName, $keys );
        }

        // No icon? If so use default
        if ( $icon === false )
        {
            if ( $themeINI->hasVariable( $iniGroup, 'Default' ) )
                $icon = $themeINI->variable( $iniGroup, 'Default' );
            if ( $ini->hasVariable( $iniGroup, 'Default' ) )
                $icon = $ini->variable( $iniGroup, 'Default' );
        }
        return $icon;
    }

    /**
     * The icon a theme has for one of $keys when the mapped $icon is not a file of that theme. A mapping names a file
     * of the theme it was written for: an extension's ClassMap[]=filesystems/folder.png is a crystal path and, read as
     * an override, it replaced the theme's own mapping of that key everywhere. Under another theme (bootstrap-icons
     * in admin4) the class then lost its icon. Without a theme path (an old caller) $icon is returned as it is.
     *
     * @return string|false
     */
    static function themeOwnIcon( $icon, $siteDir, $themePath, $sizePath, $iniGroup, $mapName, array $keys )
    {
        if ( $themePath === false || $icon === false || self::themeHasFile( $siteDir . $themePath, array( $sizePath ), $icon ) )
            return $icon;
        $own = self::themeOwnMap( $themePath, $iniGroup, $mapName );
        foreach ( $keys as $key )
        {
            if ( isset( $own[$key] ) && self::themeHasFile( $siteDir . $themePath, array( $sizePath ), $own[$key] ) )
                return $own[$key];
        }
        return $icon;
    }

    /**
     * The map of $iniGroup/$mapName in the theme's own icon.ini, without the icon.ini overrides of the settings and
     * the extensions that eZINI::instance() adds to it. $themePath is relative to the installation (repository/theme),
     * as eZINI::instance( 'icon.ini', $themePath ) reads it above: eZINI reads no absolute directory (measured: an
     * absolute path gives an empty file). Read once per theme and process.
     *
     * @return array
     */
    static function themeOwnMap( $themePath, $iniGroup, $mapName )
    {
        static $inis = array();
        if ( !isset( $inis[$themePath] ) )
            $inis[$themePath] = new eZINI( 'icon.ini', $themePath, null, false, false, true );
        $themeINI = $inis[$themePath];
        if ( !$themeINI->hasVariable( $iniGroup, $mapName ) )
            return array();
        $map = $themeINI->variable( $iniGroup, $mapName );
        return is_array( $map ) ? $map : array();
    }

    /**
     * Whether $file is in one of the size directories of the theme.
     */
    static function themeHasFile( $themeDir, array $sizePaths, $file )
    {
        if ( !is_string( $file ) || $file === '' )
            return false;
        foreach ( $sizePaths as $sizePath )
        {
            if ( is_file( $themeDir . '/' . $sizePath . '/' . $file ) )
                return true;
        }
        return false;
    }

    /// \privatesection
    public $Operators;
    public $IconInfo;
}
?>

<?php
/**
 * The settings extension wizard: an extension that is mostly ini files.
 *
 * A good deal of what this system can be told to do differently is told in
 * settings rather than in code. None of it is hard; all of it is in a shape
 * nobody remembers, spread over half a dozen files, with a rule about where the
 * file has to live for anything to read it at all.
 *
 * So this writes those files. Six things it knows about:
 *
 *   image aliases       a size and a set of filters, available to every template
 *   event listeners     a callback on a kernel event, plus the class behind it
 *   view cache rules    what else has to be rebuilt when one object is published
 *   collected info      what happens when a visitor fills in a form
 *   trigger operations  which operations a workflow may be bound to
 *   siteaccess settings settings that apply to one siteaccess only
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */


// #16915: on a read-only code directory this view writes nothing and says so
if ( $readOnlyResult = expWritableDir::guardView( 'setup/expsettingsextensionwizard' ) )
{
    return $readOnlyResult;
}

if ( !class_exists( 'expSettingsExtensionWizard', false ) ) {
class expSettingsExtensionWizard extends expExtensionWizard
{
    /**
     * What wrote the files, for the head of each one.
     *
     * @return string
     */
    public static function wizardName()
    {
        return 'settings extension wizard';
    }

    // ── What it can write ────────────────────────────────────────────────────

    /**
     * The six, each its own ini file and its own set of questions.
     *
     * @return array
     */
    public static function topics()
    {
        return array(

        'image' => array(
            'label'   => 'Image aliases',
            'ini'     => 'image.ini',
            'default' => true,
            'summary' => 'A named size, with the filters that produce it.',
            'what'    => 'Every image attribute is stored once and served in as many sizes as there are aliases. A template asks for one by name; the file is made the first time it is asked for and kept. Adding an alias costs nothing until something asks for it, and removing one that content still asks for leaves broken images.',
            'note'    => 'Aliases are generated on demand, so a new one appears on old content as soon as a template asks. Changing the filters on an existing alias does not: the old files have to be cleared with bin/php/ezimagealias.php or they are served as they were.' ),

        'event' => array(
            'label'   => 'Event listeners',
            'ini'     => 'site.ini',
            'default' => false,
            'summary' => 'A callback on something the kernel announces.',
            'what'    => 'The kernel announces a few dozen things as they happen - a cache being cleared, a request arriving, a response about to be sent - and anything listening is called. It is the lightest way to add behavior: no module, no handler, no class to replace, just a static method that runs when something happens.',
            'note'    => 'Two kinds of event. A notify event tells you something happened and ignores what you return. A filter event hands you a value and uses what you give back, so a filter listener that forgets to return the value destroys it.' ),

        'viewcache' => array(
            'label'   => 'View cache clearing rules',
            'ini'     => 'viewcache.ini',
            'default' => false,
            'summary' => 'What else has to be rebuilt when one object is published.',
            'what'    => 'Publishing clears the cache for the object, its parents and what relates to it. Anything else showing that content - a listing, a count, a menu somewhere else entirely - keeps showing what it showed before. These rules are how the system is told about those.',
            'note'    => 'SmartCacheClear has to be enabled for any of this to be read, and the group has to be named after the class identifier exactly. A rule under a name no class has is not an error; it simply never runs.' ),

        'collect' => array(
            'label'   => 'Information collection',
            'ini'     => 'collect.ini',
            'default' => false,
            'summary' => 'What happens when a visitor fills in a form built out of content.',
            'what'    => 'A poll, a contact form and a booking are all the same thing: a content class with information collector attributes. What separates them is here - what the submission is called, whether it is kept, whether it is emailed, and what the visitor is shown afterwards. All of it matched per content class.',
            'note'    => 'Collected information is stored against the object rather than in it, so it survives the content being edited and is not carried by a package. Whoever owns the site owns that data.' ),

        'trigger' => array(
            'label'   => 'Trigger operations',
            'ini'     => 'workflow.ini',
            'default' => false,
            'summary' => 'Which operations a workflow may be bound to.',
            'what'    => 'A workflow runs at a trigger, and a trigger is an operation plus a moment - before or after. Only the operations listed here can be bound to in the admin; the rest are invisible, however much code is behind them.',
            'note'    => 'Listing an operation makes it bindable. It does not bind anything: that is done in the admin, under Setup, and is a row in the database rather than a setting.' ),

        'siteaccess' => array(
            'label'   => 'Siteaccess settings',
            'ini'     => 'site.ini',
            'default' => false,
            'summary' => 'Settings that apply to one siteaccess only, kept with the extension.',
            'what'    => 'Settings in settings/siteaccess/ belong to the installation and are awkward to deploy with an extension. The same settings under an extension travel with it, and can be switched on and off with it. It is also what makes a site extension possible: one package carrying a whole site - its design, its siteaccesses, its overrides and its code.',
            'note'    => 'These are only read when the extension is listed in ActiveAccessExtensions[] as well as ActiveExtensions[]. Being active is not enough, and this is the line that is forgotten.' ),

        'roots' => array(
            'label'   => 'Additional extension roots',
            'ini'     => 'site.ini',
            'default' => false,
            'summary' => 'Somewhere other than extension/ for extensions to live.',
            'what'    => 'A second root - extension_src/ is the usual name - separates what a project wrote from what it took from elsewhere, so who owns a package is readable off the directory layout rather than off a list somebody maintains. Everything in the kernel goes through eZExtension::extensionPath(), so a new root is seen by all of it at once.',
            'note'    => 'An extension of the same name in a later root shadows the one before it. That is how a vendor package is forked without being edited - copy it across, change it there - and also how one gets shadowed by accident. The autoload generator scans every root, so the autoloads have to be regenerated after adding one.' ),

        'icons' => array(
            'label'   => 'Icon theme',
            'ini'     => 'icon.ini',
            'default' => false,
            'summary' => 'A set of icons an extension brings with it.',
            'what'    => 'Icons used to mean patching the kernel or copying files into share/icons. An extension can now carry a theme of its own, searched before the ones that ship, with the whole chain falling back: this theme, then any additional themes, then the standard one, and within each, extensions before share/icons.',
            'note'    => 'A missing icon takes the theme default rather than drawing a broken image, so a half finished theme is safe to install. Icons are served as static files, so none of this costs php time per image.' ),
        );
    }

    /**
     * The image filters that ship, with what each one takes.
     *
     * Every one of these is supported by both converters. There are more that
     * are not, and an alias using one of those works until the day somebody
     * installs the site without ImageMagick.
     *
     * @return array
     */
    public static function filters()
    {
        return array(
            'geometry/scale'                => array( 'takes' => 'width;height', 'what' => 'Fits the image inside a box, keeping its shape. Enlarges a small image to fill it.' ),
            'geometry/scaledownonly'        => array( 'takes' => 'width;height', 'what' => 'The same, but never enlarges. What almost every alias wants: a thumbnail of a small image should stay small rather than go soft.' ),
            'geometry/scaleexact'           => array( 'takes' => 'width;height', 'what' => 'Forces exactly this size, changing the shape of the image to do it.' ),
            'geometry/scalewidth'           => array( 'takes' => 'width',        'what' => 'Sets the width and lets the height follow.' ),
            'geometry/scalewidthdownonly'   => array( 'takes' => 'width',        'what' => 'The same, but never enlarges.' ),
            'geometry/scaleheight'          => array( 'takes' => 'height',       'what' => 'Sets the height and lets the width follow.' ),
            'geometry/scaleheightdownonly'  => array( 'takes' => 'height',       'what' => 'The same, but never enlarges.' ),
            'geometry/scalepercent'         => array( 'takes' => 'x;y',          'what' => 'Scales by a percentage rather than to a size.' ),
            'geometry/crop'                 => array( 'takes' => 'x;y;w;h',      'what' => 'Cuts a rectangle out. Combined with a scale this is how a fixed size thumbnail is made without distortion.' ),
            'colorspace/gray'               => array( 'takes' => '',             'what' => 'Takes the color out.' ),
            'colorspace/transparent'        => array( 'takes' => '',             'what' => 'Keeps transparency through the conversion. Without it a transparent png can come out with a black background.' ),
            'filter/swirl'                  => array( 'takes' => 'degrees',      'what' => 'Twists the image. Of no use to anybody, and in every example ever written.' ),
            'border/color'                  => array( 'takes' => 'colour',       'what' => 'A border in a named or hex color.' ),
            'flatten'                       => array( 'takes' => '',             'what' => 'Flattens layers into one. Needed for some source formats before anything else will work.' ),
        );
    }

    /**
     * The events something can listen to, and what each is for.
     *
     * The list and the kinds come from the survey, which sweeps them out of the
     * source. They used to be written here by hand, and by the time anybody
     * looked three of them were wrong: request/preinput and request/input were
     * called filters and are notifies, and content/cache was called a notify
     * and is announced both ways. Getting that backwards matters - a listener
     * on a filter that forgets to return the value destroys it - so the kernel
     * decides, and only the description is written here.
     *
     * An event with no description still appears. Better a name and no note
     * than an event this page pretends does not exist.
     *
     * @return array
     */
    public static function events()
    {
        $described = self::eventDescriptions();
        $events    = array();

        foreach ( expRADSurvey::events() as $name => $event )
            $events[$name] = array(
                'kind' => $event['kind'],
                'what' => isset( $described[$name] )
                          ? $described[$name]
                          : 'Announced in ' . implode( ', ', array_slice( $event['where'], 0, 2 ) )
                            . '. Read the call to see what it is handed.',
                // 'what' is also written into the generated files, so it stays
                // English; the page shows an undescribed event through these.
                'described' => isset( $described[$name] ),
                'announced' => implode( ', ', array_slice( $event['where'], 0, 2 ) ) );

        return $events;
    }

    /**
     * What each event is for, where anybody has said.
     *
     * @return array
     */
    protected static function eventDescriptions()
    {
        return array(
            'collaboration/item/access' => 'Whether the current user may open a collaboration item and act on it (collaboration/item, collaboration/action): whether they take part, with the item and the user. Only true allows; how a supervisor of an approval sees it. Approving still needs the approver role.',
            'content/cache' => 'View caches are being cleared for a list of nodes.',
            'content/cache/all' => 'Every view cache is being cleared.',
            'content/cache/version' => 'One version of one object had its cache cleared.',
            'content/class/cache' => 'A content class changed and its cache is going.',
            'content/download' => 'A file attribute is being served. Where a download count belongs.',
            'content/download/access' => 'Whether the current user may download a file: the kernel\'s answer (true or false) with the object, the attribute and the version. Only true lets the file out; how an approver who may read only the version gets the file.',
            'content/edit/access' => 'Whether the current user may edit an object (eZContentObject::editAccess(), asked by every edit check of content/edit, content/history, content/versionview, content/multiedit, the online editor and the REST interface): the kernel\'s answer with the object, the version or null, the user ID and the language. Only true allows; how further editors of a draft get in.',
            'content/notification/create' => 'A publication is about to become a notification event: true (false for "Publish without notification") with the object ID and the version. Anything but true leaves the event out, so nobody is told.',
            'content/section/cache' => 'A section changed.',
            'content/state/assign' => 'An object state was assigned to an object.',
            'content/translations/cache' => 'The list of languages changed.',
            'content/view/cachekeys' => 'The keys a view cache file name is made from (userroles, userlimitedlist, viewparameters, ...), with the user, node and view mode. The keys returned are used: add one for a permission the roles do not show, or leave some out for pages that are the same for everyone. Node, view mode, language, offset and layout always stay; values must be strings or numbers.',
            'content/view' => 'A node is about to be viewed; the node id is passed and the one returned is used. How a request for one node is answered with another.',
            'image/alias' => 'An image alias was generated. Where a copy to somewhere else belongs.',
            'image/purgeAliases' => 'Generated image files are being removed for good.',
            'image/removeAliases' => 'Generated image files are being removed.',
            'image/trashAliases' => 'An object with images went to the trash, so its aliases went with it.',
            'module/functionlist' => 'The policy functions of a module as its module.php defines them, with the module name; the list returned is used. How an extension adds a limitation to a function of another module (a content limitation also needs its handler, site.ini [RoleSettings] LimitationHandlers[]).',
            'request/input' => 'The request, after the kernel has read it.',
            'request/preinput' => 'The request has arrived and nothing has looked at it yet.',
            'response/output' => 'The whole page, about to be sent. Whatever is returned is what the browser gets.',
            'response/preoutput' => 'The page has been built and is about to be wrapped. The last place to change what a template produced.',
            'session/cleanup' => 'Every session was forgotten.',
            'session/destroy' => 'A session was forgotten, which happens on logout.',
            'session/gc' => 'Old sessions were collected.',
            'session/regenerate' => 'A session was given a new id, which happens on login.',
            'user/cache/all' => 'Every user cache is going, which happens when roles change.',
        );
    }

    /**
     * The ways a view cache rule can reach other content.
     *
     * @return array
     */
    public static function clearMethods()
    {
        return array(
            'object'    => 'The object itself, and nothing else.',
            'parent'    => 'Its parents, up to MaxParents.',
            'relating'  => 'Everything that relates to it. The expensive one, and usually the one that was wanted.',
            'keyword'   => 'Everything sharing a keyword with it.',
            'siblings'  => 'Everything beside it under the same parent. What a listing of a folder needs.',
            'children'  => 'Everything under it.',
            'all'       => 'The whole view cache. Correct, ruinous, and occasionally the only thing that works.',
            'none'      => 'Nothing at all. For content that is never shown anywhere but on its own page.',
        );
    }

    /**
     * What a collected information form can be told to do.
     *
     * @return array
     */
    public static function collectTypes()
    {
        return array(
            'form'     => 'A form. Kept, and the visitor is shown a thank you.',
            'poll'     => 'A poll. Kept, and the visitor is shown the result.',
            'feedback' => 'Feedback. Emailed, and not necessarily kept.',
        );
    }

    // ── What this wizard can put in ──────────────────────────────────────────

    /**
     * @return array
     */
    public static function parts()
    {
        $parts = array();

        foreach ( self::topics() as $key => $topic )
            $parts[$key] = array(
                'label'       => $topic['label'],
                'description' => $topic['summary'] . ' Written to ' . $topic['ini'] . '.',
                'default'     => $topic['default'] );

        return array_merge( $parts, array(
            'listener' => array(
                'label' => 'Listener class',
                'description' => 'The class the event listeners point at, with a method per event and a note saying whether what it returns is used or ignored. Written only when events are chosen.',
                'default' => true ),
            'examples' => array(
                'label' => 'API examples',
                'description' => 'How to read these settings back from code, how to write an ini from a script without losing its comments, and how to find an extension whatever root it lives in.',
                'default' => true ),
            'readme' => array(
                'label' => 'README.md',
                'description' => 'What each setting does, why it is where it is, and what has to be cleared before it takes effect.',
                'default' => true ),
            'ezinfo' => array(
                'label' => 'ezinfo.php',
                'description' => 'What the admin interface reads to show the extension name, version and license.',
                'default' => true ),
            'extension_xml' => array(
                'label' => 'extension.xml',
                'description' => 'The packaged description of the extension.',
                'default' => true ),
            'composer' => array(
                'label' => 'composer.json',
                'description' => 'So the extension can be required by name rather than copied in.',
                'default' => true ),
            'gitignore' => array(
                'label' => '.gitignore',
                'description' => 'Keeps editor leftovers and build output out of the repository.',
                'default' => true ),
            'licence' => array(
                'label' => 'LICENSE',
                'description' => 'The license text named below. On by default: an extension with no license file says nothing about how it may be used.',
                'default' => true ),
        ) );
    }

    // ── Settings ─────────────────────────────────────────────────────────────

    /**
     * Everything the wizard was asked for.
     *
     * @param array $input
     * @return array
     */
    public static function settings( array $input )
    {
        $settings = array(
            'name'     => self::safeName( isset( $input['name'] ) ? $input['name'] : '' ),
            'class'    => self::safeClass( isset( $input['class'] ) ? $input['class'] : '' ),
            'title'    => self::text( isset( $input['title'] ) ? $input['title'] : '', 120 ),
            'summary'  => self::text( isset( $input['summary'] ) ? $input['summary'] : '', 250 ),
            'author'   => self::text( isset( $input['author'] ) ? $input['author'] : '', 120 ),
            'vendor'   => self::safeName( isset( $input['vendor'] ) ? $input['vendor'] : '', true ),
            'version'  => self::text( isset( $input['version'] ) ? $input['version'] : '', 20 ),
            'licence'  => self::licence_id( isset( $input['licence'] ) ? $input['licence'] : '' ),
            'siteaccess' => self::safeIdentifier( isset( $input['siteaccess'] ) ? $input['siteaccess'] : '' ),
            'theme'      => self::safeIdentifier( isset( $input['theme'] ) ? $input['theme'] : '' ),
        );

        $settings['aliases']   = self::aliasList( isset( $input['aliases'] ) ? $input['aliases'] : '' );
        $settings['events']    = self::chosenEvents( isset( $input['events'] ) ? $input['events'] : null );
        $settings['rules']     = self::ruleList( isset( $input['rules'] ) ? $input['rules'] : '' );
        $settings['forms']     = self::formList( isset( $input['forms'] ) ? $input['forms'] : '' );
        $settings['operations']= self::operationList( isset( $input['operations'] ) ? $input['operations'] : '' );
        $settings['overrides'] = self::overrideList( isset( $input['overrides'] ) ? $input['overrides'] : '' );
        $settings['roots']     = self::rootList( isset( $input['roots'] ) ? $input['roots'] : '' );
        $settings['sizes']     = self::sizeList( isset( $input['sizes'] ) ? $input['sizes'] : '' );

        if ( $settings['class'] === '' && $settings['name'] !== '' )
            $settings['class'] = self::safeClass( str_replace( '_', '', $settings['name'] ) . 'Listener' );
        if ( $settings['title'] === '' && $settings['name'] !== '' )
            $settings['title'] = ucwords( str_replace( '_', ' ', $settings['name'] ) );
        if ( $settings['version'] === '' )
            $settings['version'] = '1.0.0';
        if ( $settings['vendor'] === '' )
            $settings['vendor'] = 'exponential';
        if ( $settings['summary'] === '' )
            $settings['summary'] = 'Settings for Exponential.';
        if ( $settings['theme'] === '' && $settings['name'] !== '' )
            $settings['theme'] = self::safeIdentifier( $settings['name'] );
        if ( count( $settings['sizes'] ) === 0 )
            $settings['sizes'] = array( array( 'name' => 'normal', 'directory' => '32x32' ),
                                        array( 'name' => 'small',  'directory' => '16x16' ) );

        $chosen = isset( $input['parts'] ) && is_array( $input['parts'] ) ? $input['parts'] : null;
        foreach ( self::parts() as $key => $part )
            $settings['parts'][$key] = $chosen === null ? $part['default'] : in_array( $key, $chosen, true );

        return $settings;
    }

    /**
     * The image aliases, one per line: a name, then the filters.
     *
     * @param mixed $value
     * @return array
     */
    public static function aliasList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $known   = self::filters();
        $aliases = array();

        foreach ( preg_split( '/[\r\n]+/', (string) $value ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' )
                continue;

            $colon = strpos( $line, ':' );
            $name  = self::safeIdentifier( $colon === false ? $line : substr( $line, 0, $colon ) );

            if ( $name === '' )
                continue;

            $filters = array();
            if ( $colon !== false )
                foreach ( explode( ',', substr( $line, $colon + 1 ) ) as $filter )
                {
                    $filter = trim( $filter );
                    if ( $filter === '' )
                        continue;

                    // A filter is a name, then optionally = and its arguments.
                    // Nothing else may be in it: whatever is written here ends
                    // up on a command line when ImageMagick is the converter.
                    if ( !preg_match( '#^([a-z]+(?:/[a-z]+)?)(?:=([0-9;.,%-]*))?$#i', $filter, $found ) )
                        continue;

                    $filters[] = array( 'name'  => $found[1],
                                        'args'  => isset( $found[2] ) ? $found[2] : '',
                                        'known' => isset( $known[$found[1]] ) );
                }

            $aliases[] = array( 'name' => $name, 'filters' => $filters );

            if ( count( $aliases ) >= 30 )
                break;
        }

        return $aliases;
    }

    /**
     * Which events were chosen, keeping only ones the kernel announces.
     *
     * @param mixed $value
     * @return array of string
     */
    public static function chosenEvents( $value )
    {
        if ( !is_array( $value ) )
            return array();

        $known  = self::events();
        $chosen = array();

        foreach ( $value as $event )
            if ( is_string( $event ) && isset( $known[$event] ) && !in_array( $event, $chosen, true ) )
                $chosen[] = $event;

        return $chosen;
    }

    /**
     * The view cache rules, one per line: a class identifier, then the methods.
     *
     * @param mixed $value
     * @return array
     */
    public static function ruleList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $methods = self::clearMethods();
        $rules   = array();

        foreach ( preg_split( '/[\r\n]+/', (string) $value ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' )
                continue;

            $colon = strpos( $line, ':' );
            $class = self::safeIdentifier( $colon === false ? $line : substr( $line, 0, $colon ) );

            if ( $class === '' )
                continue;

            $chosen = array();
            $depends = array();

            if ( $colon !== false )
                foreach ( explode( ',', substr( $line, $colon + 1 ) ) as $word )
                {
                    $word = self::safeIdentifier( $word );

                    if ( $word === '' )
                        continue;

                    if ( isset( $methods[$word] ) )
                        $chosen[] = $word;
                    else
                        $depends[] = $word;
                }

            $rules[] = array( 'class'   => $class,
                              'methods' => array_values( array_unique( $chosen ) ),
                              'depends' => array_values( array_unique( $depends ) ) );

            if ( count( $rules ) >= 30 )
                break;
        }

        return $rules;
    }

    /**
     * The collected information forms, one per line: a class, then a type.
     *
     * @param mixed $value
     * @return array
     */
    public static function formList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $types = self::collectTypes();
        $forms = array();

        foreach ( preg_split( '/[\r\n]+/', (string) $value ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' )
                continue;

            $bits  = preg_split( '/[\s,:]+/', $line );
            $class = self::safeIdentifier( isset( $bits[0] ) ? $bits[0] : '' );

            if ( $class === '' )
                continue;

            $type = isset( $bits[1] ) && isset( $types[strtolower( $bits[1] )] ) ? strtolower( $bits[1] ) : 'form';
            $mail = !isset( $bits[2] ) || !in_array( strtolower( $bits[2] ), array( 'nomail', 'no', 'off' ), true );

            $forms[] = array( 'class' => $class, 'type' => $type, 'mail' => $mail );

            if ( count( $forms ) >= 30 )
                break;
        }

        return $forms;
    }

    /**
     * The trigger operations to make bindable.
     *
     * @param mixed $value
     * @return array of string
     */
    public static function operationList( $value )
    {
        if ( is_array( $value ) )
            $value = implode( ',', array_filter( $value, 'is_scalar' ) );

        if ( !is_scalar( $value ) )
            return array();

        $operations = array();

        foreach ( preg_split( '/[\s,;]+/', (string) $value ) as $operation )
        {
            $operation = self::safeIdentifier( $operation );

            if ( $operation !== '' && !in_array( $operation, $operations, true ) )
                $operations[] = $operation;

            if ( count( $operations ) >= 40 )
                break;
        }

        return $operations;
    }

    /**
     * The siteaccess settings, one per line: file, section, setting, value.
     *
     * @param mixed $value
     * @return array
     */
    public static function overrideList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $overrides = array();

        foreach ( preg_split( '/[\r\n]+/', (string) $value ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' )
                continue;

            // site.ini [SiteSettings] DefaultPage=content/view/full/2
            if ( !preg_match( '/^([a-z0-9_]+\.ini)\s*\[([A-Za-z0-9_-]+)\]\s*([A-Za-z][A-Za-z0-9_]*(?:\[[^\]]*\])?)\s*=\s*(.*)$/i',
                              $line, $found ) )
                continue;

            $overrides[] = array( 'ini'      => strtolower( $found[1] ),
                                  'section'  => $found[2],
                                  // The key of an array setting can hold anything but "]",
                                  // and it is written into the ini file's php comment too
                                  'variable' => self::commentText( $found[3] ),
                                  'value'    => self::iniValue( $found[4], 400 ) );

            if ( count( $overrides ) >= 60 )
                break;
        }

        return $overrides;
    }

    /**
     * The extension roots, one per line.
     *
     * A root is a directory relative to the installation. Absolute paths and
     * anything climbing out with .. are refused: this ends up in an ini that
     * decides where php is loaded from, and it is the last place to be relaxed
     * about a path.
     *
     * @param mixed $value
     * @return array of string
     */
    public static function rootList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $roots = array();

        foreach ( preg_split( '/[\r\n,]+/', (string) $value ) as $line )
        {
            $line = trim( $line );

            if ( $line === '' )
                continue;

            // An absolute path is refused rather than made relative by taking
            // the slash off. /etc is not a request for ./etc, and turning one
            // into the other is how a typo becomes a root nobody meant.
            if ( $line[0] === '/' || $line[0] === '\\' || preg_match( '#^[A-Za-z]:#', $line ) )
                continue;

            $line = rtrim( $line, '/' );

            if ( $line === '' )
                continue;

            if ( !preg_match( '#^[A-Za-z0-9_][A-Za-z0-9_.-]*(/[A-Za-z0-9_][A-Za-z0-9_.-]*)*$#', $line ) )
                continue;

            if ( strpos( $line, '..' ) !== false )
                continue;

            if ( !in_array( $line, $roots, true ) )
                $roots[] = $line;

            if ( count( $roots ) >= 10 )
                break;
        }

        return $roots;
    }

    /**
     * The icon sizes, one per line: a name, then the directory it lives in.
     *
     * @param mixed $value
     * @return array
     */
    public static function sizeList( $value )
    {
        if ( !is_scalar( $value ) )
            return array();

        $sizes = array();

        foreach ( preg_split( '/[\r\n,]+/', (string) $value ) as $line )
        {
            $line = trim( $line );

            if ( $line === '' )
                continue;

            $bits      = preg_split( '/[\s:=]+/', $line );
            $name      = self::safeIdentifier( isset( $bits[0] ) ? $bits[0] : '' );
            $directory = isset( $bits[1] ) ? trim( $bits[1] ) : '';

            if ( $name === '' || !preg_match( '/^[A-Za-z0-9_-]{1,20}$/', $directory ) )
                continue;

            $sizes[] = array( 'name' => $name, 'directory' => $directory );

            if ( count( $sizes ) >= 10 )
                break;
        }

        return $sizes;
    }

    /**
     * A class name: letters and digits, starting with a letter.
     *
     * @param string $value
     * @return string
     */
    public static function safeClass( $value )
    {
        if ( !is_string( $value ) )
            return '';

        $value = preg_replace( '/[^A-Za-z0-9_]+/', '', $value );

        return $value !== null && preg_match( '/^[A-Za-z][A-Za-z0-9_]{2,60}$/', $value ) ? $value : '';
    }

    /**
     * A lower case identifier: a class identifier, an alias, a siteaccess.
     *
     * @param mixed $value
     * @return string
     */
    public static function safeIdentifier( $value )
    {
        if ( !is_scalar( $value ) )
            return '';

        $value = strtolower( preg_replace( '/[^A-Za-z0-9_]+/', '_', (string) $value ) );
        $value = trim( (string) $value, '_' );

        return preg_match( '/^[a-z][a-z0-9_]{0,60}$/', $value ) ? $value : '';
    }

    /**
     * What is wrong with these settings.
     *
     * @param array $settings
     * @return array of string
     */
    public static function problems( array $settings )
    {
        $problems = array();

        // A problem about something that already exists is keyed 'exists...':
        // archive() leaves those out, because they are a reason not to write
        // over what is there, not a reason to refuse a copy to look at.
        if ( $settings['name'] === '' )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'The extension needs a name: lower case letters, digits and underscores, three to forty one characters, starting with a letter.' );

        if ( $settings['name'] !== '' && is_dir( self::extensionPath( $settings['name'] ) ) )
            $problems['exists'] = ezpI18n::tr( 'kernel/setup/rad', 'extension/%name already exists. Choose another name, or remove it first.', null, array( '%name' => $settings['name'] ) );

        if ( count( self::chosenTopics( $settings ) ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Choose at least one thing for this extension to say, or there is nothing to write.' );

        if ( $settings['parts']['image'] && count( $settings['aliases'] ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Image aliases were chosen and none were named.' );

        if ( $settings['parts']['event'] )
        {
            if ( count( $settings['events'] ) === 0 )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Event listeners were chosen and no events were picked.' );

            if ( $settings['class'] === '' )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'The listener class needs a name: letters and digits, starting with a letter.' );

            if ( $settings['class'] !== '' && class_exists( $settings['class'] ) )
                $problems['exists_class'] = ezpI18n::tr( 'kernel/setup/rad', 'A class called %class already exists on this installation. Choose another name.', null, array( '%class' => $settings['class'] ) );
        }

        if ( $settings['parts']['viewcache'] && count( $settings['rules'] ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'View cache rules were chosen and none were written.' );

        if ( $settings['parts']['collect'] && count( $settings['forms'] ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Information collection was chosen and no content class was named.' );

        if ( $settings['parts']['trigger'] && count( $settings['operations'] ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Trigger operations were chosen and none were named.' );

        if ( $settings['parts']['roots'] && count( $settings['roots'] ) === 0 )
            $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Additional extension roots were chosen and none were named. One per line, relative to the installation: %example', null, array( '%example' => 'extension_src' ) );

        foreach ( $settings['roots'] as $root )
            if ( $root === 'extension' )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', '%root is already the first root and does not need naming again. Naming it twice changes nothing, but it reads as though it does.', null, array( '%root' => 'extension' ) );

        if ( $settings['parts']['icons'] )
        {
            if ( $settings['theme'] === '' )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'An icon theme needs a name: lower case letters, digits and underscores.' );

            if ( count( $settings['sizes'] ) === 0 )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'An icon theme needs at least one size. One per line, as: %example', null, array( '%example' => 'normal 32x32' ) );

            foreach ( self::takenThemes( $settings ) as $theme )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'An icon theme called %theme is already searched on this installation. Two themes of the same name shadow each other by root order rather than merging; choose another name.', null, array( '%theme' => $theme ) );
        }

        if ( $settings['parts']['siteaccess'] )
        {
            if ( $settings['siteaccess'] === '' )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Siteaccess settings were chosen and no siteaccess was named.' );

            if ( count( $settings['overrides'] ) === 0 )
                $problems[] = ezpI18n::tr( 'kernel/setup/rad', 'Siteaccess settings were chosen and none were written. One per line, as: %example', null, array( '%example' => 'site.ini [SiteSettings] DefaultPage=content/view/full/2' ) );
        }

        // An alias that already exists would be redefined rather than added,
        // and every image on the site would quietly change size.
        foreach ( self::takenAliases( $settings ) as $alias )
            $problems['exists_alias_' . $alias] = ezpI18n::tr( 'kernel/setup/rad', 'An image alias called %alias already exists on this installation. Writing it again redefines it, and every image served through it changes. Choose another name, or say so deliberately by removing this check.', null, array( '%alias' => $alias ) );

        // The licence is a strict choice from package.ini [LicenseSettings], checked here as well
        // as in the form, so a posted value that is not configured is never written
        $problems += self::licenceProblems( $settings );

        return $problems;
    }

    /**
     * Whether an icon theme of this name is already searched.
     *
     * @param array $settings
     * @return array of string
     */
    public static function takenThemes( array $settings )
    {
        if ( !$settings['parts']['icons'] || $settings['theme'] === '' )
            return array();

        $ini    = eZINI::instance( 'icon.ini' );
        $themes = array();

        foreach ( array( 'Theme', 'StandardTheme' ) as $variable )
            if ( $ini->hasVariable( 'IconSettings', $variable ) )
                $themes[] = (string) $ini->variable( 'IconSettings', $variable );

        foreach ( array( 'AdditionalThemeList', 'DesignTheme' ) as $variable )
            if ( $ini->hasVariable( 'IconSettings', $variable ) )
                foreach ( (array) $ini->variable( 'IconSettings', $variable ) as $theme )
                    $themes[] = (string) $theme;

        return in_array( $settings['theme'], $themes, true ) ? array( $settings['theme'] ) : array();
    }

    /**
     * Which of the chosen alias names this installation already has.
     *
     * @param array $settings
     * @return array of string
     */
    public static function takenAliases( array $settings )
    {
        if ( !$settings['parts']['image'] || count( $settings['aliases'] ) === 0 )
            return array();

        $existing = (array) eZINI::instance( 'image.ini' )->variable( 'AliasSettings', 'AliasList' );
        $taken    = array();

        foreach ( $settings['aliases'] as $alias )
            if ( in_array( $alias['name'], $existing, true ) )
                $taken[] = $alias['name'];

        return $taken;
    }

    /**
     * The topics that were chosen and have something to say.
     *
     * @param array $settings
     * @return array of string
     */
    public static function chosenTopics( array $settings )
    {
        $has = array(
            'image'      => count( $settings['aliases'] ),
            'event'      => count( $settings['events'] ),
            'viewcache'  => count( $settings['rules'] ),
            'collect'    => count( $settings['forms'] ),
            'trigger'    => count( $settings['operations'] ),
            'siteaccess' => count( $settings['overrides'] ) && $settings['siteaccess'] !== '',
            'roots'      => count( $settings['roots'] ),
            'icons'      => $settings['theme'] !== '' && count( $settings['sizes'] ) );

        $chosen = array();
        foreach ( self::topics() as $key => $topic )
            if ( !empty( $settings['parts'][$key] ) && !empty( $has[$key] ) )
                $chosen[] = $key;

        return $chosen;
    }

    // ── What it writes ───────────────────────────────────────────────────────

    /**
     * Every file the extension is made of.
     *
     * @param array $settings
     * @return array
     */
    public static function files( array $settings )
    {
        if ( $settings['name'] === '' )
            return array();

        $topics = self::chosenTopics( $settings );

        if ( count( $topics ) === 0 )
            return array();

        $parts = $settings['parts'];
        $files = array();

        if ( in_array( 'image', $topics, true ) )
            $files['settings/image.ini.append.php'] = self::imageIni( $settings );

        if ( in_array( 'event', $topics, true ) )
        {
            $files['settings/site.ini.append.php'] = self::eventIni( $settings );

            if ( $parts['listener'] )
                $files['classes/' . strtolower( $settings['class'] ) . '.php'] = self::listenerClass( $settings );

            // a limitation added through module/functionlist needs a handler as well
            if ( $parts['listener'] && in_array( 'module/functionlist', $settings['events'], true ) )
                $files['classes/' . strtolower( self::limitationHandlerName( $settings['class'] ) ) . '.php'] = self::limitationHandlerClass( $settings );
        }

        if ( in_array( 'viewcache', $topics, true ) )
            $files['settings/viewcache.ini.append.php'] = self::viewcacheIni( $settings );

        if ( in_array( 'collect', $topics, true ) )
            $files['settings/collect.ini.append.php'] = self::collectIni( $settings );

        if ( in_array( 'trigger', $topics, true ) )
            $files['settings/workflow.ini.append.php'] = self::workflowIni( $settings );

        if ( in_array( 'siteaccess', $topics, true ) )
            foreach ( self::siteaccessFiles( $settings ) as $path => $contents )
                $files[$path] = $contents;

        if ( in_array( 'roots', $topics, true ) )
        {
            $files['settings/site.ini.append.php'] = isset( $files['settings/site.ini.append.php'] )
                ? self::merged( $files['settings/site.ini.append.php'], self::rootsIni( $settings ) )
                : self::rootsIni( $settings );

            foreach ( $settings['roots'] as $root )
                $files['doc/' . str_replace( '/', '_', $root ) . '.md'] = self::rootNotes( $settings, $root );
        }

        if ( in_array( 'icons', $topics, true ) )
        {
            $files['settings/icon.ini.append.php'] = self::iconIni( $settings );
            $files['icons/' . $settings['theme'] . '/icon.ini'] = self::themeIni( $settings );

            foreach ( $settings['sizes'] as $size )
                $files['icons/' . $settings['theme'] . '/' . $size['directory'] . '/README.md']
                    = self::iconNotes( $settings, $size );
        }

        if ( $parts['examples'] )
            $files['doc/examples.php'] = self::examples( $settings );

        if ( $parts['ezinfo'] )
            $files['ezinfo.php'] = self::ezinfo( $settings );

        if ( $parts['extension_xml'] )
            $files['extension.xml'] = self::extensionXml( $settings );

        if ( $parts['composer'] )
            $files['composer.json'] = self::composerJson( $settings );

        if ( $parts['gitignore'] )
            $files['.gitignore'] = self::gitignore( $settings );

        if ( $parts['licence'] )
            $files['LICENSE'] = self::licence( $settings );

        ksort( $files );

        if ( $parts['readme'] )
        {
            $files['README.md'] = self::readme( $settings, array_keys( $files ) );
            ksort( $files );
        }

        return $files;
    }

    /**
     * The lines that switch the extension on.
     *
     * @param array $settings
     * @return string
     */
    public static function activation( array $settings )
    {
        $lines = "[ExtensionSettings]\nActiveExtensions[]=" . $settings['name'];

        if ( in_array( 'siteaccess', self::chosenTopics( $settings ), true ) )
        {
            $lines .= "\n\n# Siteaccess settings need this as well. Being active is not enough,\n";
            $lines .= "# and this is the line that is forgotten.\n";
            $lines .= "ActiveAccessExtensions[]=" . $settings['name'];
        }

        return $lines;
    }

    // ── The ini files ────────────────────────────────────────────────────────

    /**
     * image.ini: the aliases, and the list that makes them reachable.
     *
     * @param array $settings
     * @return string
     */
    protected static function imageIni( array $settings )
    {
        $known = self::filters();

        $ini  = self::iniHeader( $settings, 'Image aliases' );
        $ini .= "[AliasSettings]\n";
        $ini .= "# Adding to the list rather than replacing it. A bare AliasList[] above one\n";
        $ini .= "# of these lines would throw away every alias the system already has, and\n";
        $ini .= "# every template asking for one would get nothing.\n";

        foreach ( $settings['aliases'] as $alias )
            $ini .= "AliasList[]=" . $alias['name'] . "\n";

        foreach ( $settings['aliases'] as $alias )
        {
            $ini .= "\n[" . $alias['name'] . "]\n";
            $ini .= "# Built from the reference image rather than from the original, which is\n";
            $ini .= "# smaller and already right way up.\n";
            $ini .= "Reference=reference\n";

            if ( count( $alias['filters'] ) === 0 )
            {
                $ini .= "\n# No filters, so this alias is the reference image under another name.\n";
                $ini .= "# Add them as, for example:\n";
                $ini .= "# Filters[]=geometry/scaledownonly=200;200\n";
                continue;
            }

            $ini .= "\n# Cleared first, so this list is exactly what runs rather than what runs\n";
            $ini .= "# after whatever anything else said.\n";
            $ini .= "Filters[]\n";

            foreach ( $alias['filters'] as $filter )
            {
                if ( !$filter['known'] )
                    $ini .= "# Not one of the filters that ships. It may be provided by an image\n"
                          . "# converter of your own; if it is not, this alias produces nothing.\n";
                else if ( $known[$filter['name']]['takes'] !== '' && $filter['args'] === '' )
                    $ini .= "# This filter takes " . $known[$filter['name']]['takes'] . " and none were given.\n";

                $ini .= "Filters[]=" . $filter['name'] . ( $filter['args'] !== '' ? '=' . $filter['args'] : '' ) . "\n";
            }
        }

        $ini .= "\n# Aliases are made the first time something asks for one, so a new alias\n";
        $ini .= "# appears on old content by itself. Changing the filters on an existing\n";
        $ini .= "# alias does not: the files already made are served as they are until\n";
        $ini .= "#\n";
        $ini .= "#     php bin/php/ezimagealias.php --remove-aliases\n";
        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * site.ini: the listeners.
     *
     * @param array $settings
     * @return string
     */
    protected static function eventIni( array $settings )
    {
        $events = self::events();

        $ini  = self::iniHeader( $settings, 'Event listeners' );
        $ini .= "[Event]\n";
        $ini .= "# Each line is an event, then @, then what to call. Adding to the list\n";
        $ini .= "# rather than replacing it: a bare Listeners[] here would silence every\n";
        $ini .= "# listener anything else registered.\n";

        foreach ( $settings['events'] as $event )
        {
            $method = self::methodFor( $event );

            $ini .= "\n# " . wordwrap( $events[$event]['what'], 72, "\n# " ) . "\n";
            $ini .= "# A " . $events[$event]['kind'] . " event: what the listener returns is "
                  . ( $events[$event]['kind'] === 'filter' ? 'used' : 'ignored' ) . ".\n";
            $ini .= "Listeners[]=" . $event . "@" . $settings['class'] . "::" . $method . "\n";
        }

        // The settings the examples in the listener class read their rules from
        $exampleSettings = array();
        foreach ( $settings['events'] as $event )
        {
            $signature = self::eventSignature( $event );
            if ( $signature )
                $exampleSettings = array_merge( $exampleSettings, $signature['settings'] );
        }
        if ( $exampleSettings )
        {
            $ini .= "\n# The rules of the examples in " . $settings['class'] . ". Empty lists change nothing;\n";
            $ini .= "# take the # off a line and put in your own values once a listener reads them.\n";
            $ini .= "[" . self::settingsGroup( $settings['class'] ) . "]\n";
            $ini .= implode( "\n", $exampleSettings ) . "\n";
        }

        if ( in_array( 'module/functionlist', $settings['events'], true ) )
        {
            $group = self::settingsGroup( $settings['class'] );
            $ini .= "\n# The handler that evaluates the limitation the module/functionlist example\n";
            $ini .= "# adds: in access checks of objects, nodes and versions and in the SQL of\n";
            $ini .= "# fetches. Take the # off together with the example; a limitation that no\n";
            $ini .= "# handler evaluates denies everywhere.\n";
            $ini .= "[RoleSettings]\n";
            $ini .= "#LimitationHandlers[" . $group . "MaxDepth]=" . self::limitationHandlerName( $settings['class'] ) . "\n";
        }

        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * A method name for an event, which has slashes in it and cannot be one.
     *
     * @param string $event
     * @return string
     */
    public static function methodFor( $event )
    {
        $parts = explode( '/', (string) $event );
        $name  = array_shift( $parts );

        foreach ( $parts as $part )
            $name .= ucfirst( $part );

        return preg_replace( '/[^A-Za-z0-9_]/', '', $name );
    }

    /**
     * The class the listeners point at.
     *
     * @param array $settings
     * @return string
     */
    protected static function listenerClass( array $settings )
    {
        $events = self::events();
        $class  = $settings['class'];

        $php  = "<?php\n/**\n * " . $class . " - what runs when the kernel announces something.\n *\n";
        $php .= " * Registered in site.ini [Event] Listeners[], one line per method below.\n";
        $php .= " * Nothing constructs this class: the methods are called statically, by name,\n";
        $php .= " * so renaming one means changing the ini too.\n *\n";
        $php .= self::licenceNotice( $settings );
        $php .= " */\n\n";
        $php .= "class " . $class . "\n{\n";

        $methods = array();
        foreach ( $settings['events'] as $event )
            $methods[] = self::listenerMethod( $class, $event, $events[$event]['kind'], $events[$event]['what'] );

        $php .= implode( "\n\n", $methods ) . "\n}\n";

        return $php;
    }

    /**
     * One method of the listener class: its comment, the arguments the event hands over and a body that leaves the
     * system as it was. For an event of eventSignatures() the arguments are named and the body carries a commented
     * example that reads its rule from the extension's settings (settingsGroup()).
     *
     * @param string $class The listener class
     * @param string $event
     * @param string $kind filter or notify
     * @param string $what What the event is for
     * @return string
     */
    public static function listenerMethod( $class, $event, $kind, $what )
    {
        $method    = self::methodFor( $event );
        $filter    = $kind === 'filter';
        $signature = self::eventSignature( $event );

        $body  = "    /**\n";
        $body .= "     * " . $event . "\n";
        $body .= "     *\n";
        $body .= "     * " . wordwrap( $what, 70, "\n     * " ) . "\n";
        $body .= "     *\n";

        if ( $filter )
        {
            $body .= "     * A filter event. Whatever this returns is what the rest of the\n";
            $body .= "     * system uses, so returning nothing destroys the value. The first\n";
            $body .= "     * argument is the value; anything after it is context.\n";
            if ( $signature && $signature['only_true'] )
            {
                $body .= "     * Only true allows: false, null, 1 or 'yes' all refuse, and a\n";
                $body .= "     * listener after this one sees what this one returned.\n";
            }
        }
        else
        {
            $body .= "     * A notify event. What this returns is ignored, and nothing waits\n";
            $body .= "     * for it either - anything slow here is felt by whoever caused it.\n";
        }

        $body .= "     */\n";
        $body .= "    public static function " . $method . "( " . ( $signature ? $signature['params'] : "\$value = null" ) . " )\n    {\n";

        if ( $signature )
        {
            $group = self::settingsGroup( $class );
            foreach ( $signature['example'] as $line )
                $body .= rtrim( "        // " . str_replace( '{group}', $group, $line ) ) . "\n";
            $body .= "\n";
        }

        if ( $filter )
        {
            $body .= "        // Not written yet. Handing the value back unchanged leaves the\n";
            $body .= "        // system working exactly as it did before this listener existed.\n";
            $body .= "        return " . ( $signature ? $signature['returns'] : "\$value" ) . ";\n";
        }
        else
        {
            $body .= "        // Not written yet. Doing nothing leaves the system working\n";
            $body .= "        // exactly as it did before this listener existed.\n";
        }

        $body .= "    }";

        return $body;
    }

    /**
     * The name of the limitation handler written next to the listener class $class.
     *
     * @param string $class
     * @return string
     */
    public static function limitationHandlerName( $class )
    {
        return self::settingsGroup( $class ) . 'LimitationHandler';
    }

    /**
     * A handler of the content limitation the module/functionlist example adds (<group>MaxDepth): a working,
     * documented sample of ezpContentLimitationHandler. It allows what lies no deeper in the tree than the smallest
     * depth of the policy, decides objects, nodes and versions by their main location, and gives fetches the same
     * rule as SQL. It is only asked once it is named in site.ini [RoleSettings] LimitationHandlers[].
     *
     * @param array $settings
     * @return string
     */
    public static function limitationHandlerClass( array $settings )
    {
        $class = self::limitationHandlerName( $settings['class'] );
        $group = self::settingsGroup( $settings['class'] );

        $php  = "<?php\n/**\n * " . $class . " - evaluates the content policy limitation " . $group . "MaxDepth.\n *\n";
        $php .= " * The limitation is added to content/read by " . $settings['class'] . "::moduleFunctionlist()\n";
        $php .= " * (the filter module/functionlist) and this class is named in site.ini\n";
        $php .= " * [RoleSettings] LimitationHandlers[" . $group . "MaxDepth]. The kernel then asks it:\n";
        $php .= " *\n";
        $php .= " * - checkAccess() for each object, node or version it checks (\$node.can_read,\n";
        $php .= " *   content/view, notifications for other users). Only true allows.\n";
        $php .= " * - permissionSQL() once per policy for the SQL of list and tree fetches. It\n";
        $php .= " *   must give the same answer, or lists show what pages refuse.\n";
        $php .= " *\n";
        $php .= " * The kernel makes one instance per request. Keep nothing in static properties\n";
        $php .= " * (a persistent worker serves the next request from the same process) and take\n";
        $php .= " * the user from \$userID, never from the session: checks are made for other users.\n";
        $php .= " * An exception denies and is logged, it does not end the request.\n *\n";
        $php .= self::licenceNotice( $settings );
        $php .= " */\n\n";
        $php .= "class " . $class . " implements ezpContentLimitationHandler\n{\n";
        $php .= "    /**\n     * Whether \$subject lies no deeper than the smallest depth in \$values.\n";
        $php .= "     *\n     * @param string \$limitation\n     * @param array \$values The depths of the policy, as strings\n";
        $php .= "     * @param string \$functionName\n     * @param eZContentObject|eZContentObjectTreeNode|eZContentObjectVersion \$subject\n";
        $php .= "     * @param int \$userID The user the check is for\n     * @return bool\n     */\n";
        $php .= "    public function checkAccess( \$limitation, array \$values, \$functionName, \$subject, \$userID )\n    {\n";
        $php .= "        \$maxDepth = self::maxDepth( \$values );\n";
        $php .= "        if ( \$subject instanceof eZContentObjectVersion )\n";
        $php .= "            \$subject = \$subject->attribute( 'contentobject' );\n";
        $php .= "        if ( \$subject instanceof eZContentObject )\n";
        $php .= "            \$subject = \$subject->attribute( 'main_node' );\n";
        $php .= "        // an object without a location (a draft never published) is not in the tree yet: refused\n";
        $php .= "        return \$maxDepth > 0 && \$subject instanceof eZContentObjectTreeNode\n";
        $php .= "               && (int)\$subject->attribute( 'depth' ) <= \$maxDepth;\n    }\n\n";
        $php .= "    /**\n     * The same rule for fetches. Values are cast to integers here; for a list of\n";
        $php .= "     * values, return array( 'column' => ..., 'values' => \$values ) and the kernel\n";
        $php .= "     * casts or escapes them itself. A string must keep its quotes and parentheses\n";
        $php .= "     * balanced and hold no ; or comment, or the policy gives no access in fetches.\n";
        $php .= "     *\n     * @param string \$limitation\n     * @param array \$values\n     * @param string \$tableAliasName The alias of the node table\n";
        $php .= "     * @param int \$userID\n     * @return string|array|false\n     */\n";
        $php .= "    public function permissionSQL( \$limitation, array \$values, \$tableAliasName, \$userID )\n    {\n";
        $php .= "        \$maxDepth = self::maxDepth( \$values );\n";
        $php .= "        return \$maxDepth > 0 ? \$tableAliasName . '.depth <= ' . \$maxDepth : false;\n    }\n\n";
        $php .= "    /**\n     * The smallest positive depth of \$values, 0 when there is none.\n";
        $php .= "     *\n     * @param array \$values\n     * @return int\n     */\n";
        $php .= "    protected static function maxDepth( array \$values )\n    {\n";
        $php .= "        \$depths = array_filter( array_map( 'intval', \$values ), function ( \$depth ) { return \$depth > 0; } );\n";
        $php .= "        return \$depths ? min( \$depths ) : 0;\n    }\n}\n";

        return $php;
    }

    /**
     * The site.ini group the examples of a listener class read their rules from: the class name.
     *
     * @param string $class
     * @return string
     */
    public static function settingsGroup( $class )
    {
        return preg_replace( '/[^A-Za-z0-9_]/', '', (string) $class );
    }

    /**
     * What the access and view cache filters hand a listener, and an example of each that reads its rule from the
     * settings of the extension (site.ini [<listener class>], see eventIni()). Null for any other event, whose
     * listener gets $value.
     *
     * @param string $event
     * @return array|null params, returns, only_true, example (lines, {group} is the settings group), settings (the
     *                    commented settings eventIni() writes for it)
     */
    public static function eventSignature( $event )
    {
        $signatures = array(
            'content/edit/access' => array(
                'params'    => "\$allowed, \$object = null, \$version = null, \$userID = 0, \$language = false",
                'returns'   => "\$allowed",
                'only_true' => true,
                'example'   => array(
                    "Example: the members of the user groups in site.ini [{group}] CoEditorGroupIDs[]",
                    "edit drafts the kernel refuses them (further editors of a draft).",
                    "if ( !\$allowed && \$version instanceof eZContentObjectVersion )",
                    "{",
                    "    \$groups = eZINI::instance()->hasVariable( '{group}', 'CoEditorGroupIDs' )",
                    "        ? eZINI::instance()->variable( '{group}', 'CoEditorGroupIDs' ) : array();",
                    "    \$user = eZUser::fetch( \$userID );",
                    "    if ( \$user instanceof eZUser && array_intersect( \$groups, \$user->groups() ) )",
                    "        return true;",
                    "}" ),
                'settings'  => array( "CoEditorGroupIDs[]", "#CoEditorGroupIDs[]=12" ) ),
            'content/download/access' => array(
                'params'    => "\$allowed, \$object = null, \$attribute = null, \$version = 0",
                'returns'   => "\$allowed",
                'only_true' => true,
                'example'   => array(
                    "Example: nobody downloads the files of the classes in",
                    "site.ini [{group}] NoDownloadClasses[], whatever the kernel says.",
                    "if ( \$allowed && \$object instanceof eZContentObject && eZINI::instance()->hasVariable( '{group}', 'NoDownloadClasses' ) &&",
                    "     in_array( \$object->attribute( 'class_identifier' ), eZINI::instance()->variable( '{group}', 'NoDownloadClasses' ) ) )",
                    "    return false;" ),
                'settings'  => array( "NoDownloadClasses[]", "#NoDownloadClasses[]=internal_file" ) ),
            'collaboration/item/access' => array(
                'params'    => "\$allowed, \$item = null, \$user = null",
                'returns'   => "\$allowed",
                'only_true' => true,
                'example'   => array(
                    "Example: the users in site.ini [{group}] SupervisorUserIDs[] open every",
                    "collaboration item (approving still needs the approver role).",
                    "if ( !\$allowed && \$user instanceof eZUser && eZINI::instance()->hasVariable( '{group}', 'SupervisorUserIDs' ) &&",
                    "     in_array( (string) \$user->attribute( 'contentobject_id' ), eZINI::instance()->variable( '{group}', 'SupervisorUserIDs' ), true ) )",
                    "    return true;" ),
                'settings'  => array( "SupervisorUserIDs[]", "#SupervisorUserIDs[]=14" ) ),
            'content/notification/create' => array(
                'params'    => "\$create, \$objectID = 0, \$version = 0",
                'returns'   => "\$create",
                'only_true' => true,
                'example'   => array(
                    "Example: only publications of the classes in site.ini [{group}] NotifyClasses[]",
                    "become notifications, when that list is not empty.",
                    "\$classes = eZINI::instance()->hasVariable( '{group}', 'NotifyClasses' ) ? eZINI::instance()->variable( '{group}', 'NotifyClasses' ) : array();",
                    "if ( \$create && \$classes )",
                    "{",
                    "    \$object = eZContentObject::fetch( \$objectID );",
                    "    return \$object instanceof eZContentObject && in_array( \$object->attribute( 'class_identifier' ), \$classes );",
                    "}" ),
                'settings'  => array( "NotifyClasses[]", "#NotifyClasses[]=article" ) ),
            'content/view/cachekeys' => array(
                'params'    => "\$keys, \$context = array()",
                'returns'   => "\$keys",
                'only_true' => false,
                'example'   => array(
                    "Example: the pages of the classes in site.ini [{group}] SameForEveryoneClasses[] are",
                    "the same for every user, so the user keys are left out (one cache file for all).",
                    "Node, view mode, language, offset and layout always stay; values must be strings or numbers.",
                    "\$node = isset( \$context['node_id'] ) ? eZContentObjectTreeNode::fetch( \$context['node_id'] ) : null;",
                    "if ( \$node instanceof eZContentObjectTreeNode && eZINI::instance()->hasVariable( '{group}', 'SameForEveryoneClasses' ) &&",
                    "     in_array( \$node->attribute( 'class_identifier' ), eZINI::instance()->variable( '{group}', 'SameForEveryoneClasses' ) ) )",
                    "    unset( \$keys['userroles'], \$keys['userlimitedlist'], \$keys['discountlist'] );" ),
                'settings'  => array( "SameForEveryoneClasses[]", "#SameForEveryoneClasses[]=frontpage" ) ),
            'module/functionlist' => array(
                'params'    => "\$functionList, \$moduleName = ''",
                'returns'   => "\$functionList",
                'only_true' => false,
                'example'   => array(
                    "Example: content/read offers the limitation {group}MaxDepth, with the depths of",
                    "site.ini [{group}] MaxDepths[], so a role can let users read only the top of the tree.",
                    "Its handler is {group}LimitationHandler, next to this class, registered in site.ini",
                    "[RoleSettings] LimitationHandlers[]: a limitation no handler evaluates denies everywhere.",
                    "if ( \$moduleName === 'content' && isset( \$functionList['read'] ) && eZINI::instance()->hasVariable( '{group}', 'MaxDepths' ) )",
                    "{",
                    "    \$values = array();",
                    "    foreach ( eZINI::instance()->variable( '{group}', 'MaxDepths' ) as \$depth )",
                    "        \$values[] = array( 'Name' => ezpI18n::tr( 'extension/{group}', 'Up to depth %depth', null, array( '%depth' => (int)\$depth ) ), 'value' => (string)(int)\$depth );",
                    "    if ( \$values )",
                    "        \$functionList['read']['{group}MaxDepth'] = array( 'name' => '{group}MaxDepth', 'values' => \$values,",
                    "                                                         'label' => ezpI18n::tr( 'extension/{group}', 'Depth in the tree' ) );",
                    "}" ),
                'settings'  => array( "MaxDepths[]", "#MaxDepths[]=2", "#MaxDepths[]=3" ) ),
        );

        return isset( $signatures[$event] ) ? $signatures[$event] : null;
    }

    /**
     * viewcache.ini: what else has to go when one object is published.
     *
     * @param array $settings
     * @return string
     */
    protected static function viewcacheIni( array $settings )
    {
        $ini  = self::iniHeader( $settings, 'View cache clearing rules' );
        $ini .= "[ViewCacheSettings]\n";
        $ini .= "# Nothing below is read unless this is on. It is off by default, so an\n";
        $ini .= "# extension carrying rules has to turn it on as well as write them.\n";
        $ini .= "SmartCacheClear=enabled\n";

        foreach ( $settings['rules'] as $rule )
        {
            $ini .= "\n# What has to be rebuilt when a " . self::iniValue( $rule['class'], 60 ) . " is published.\n";
            $ini .= "# The group is named after the class identifier exactly. A group under a\n";
            $ini .= "# name no class has is not an error; it simply never runs.\n";
            $ini .= "[" . $rule['class'] . "]\n";

            if ( count( $rule['methods'] ) )
            {
                $ini .= "ClearCacheMethod[]\n";
                foreach ( $rule['methods'] as $method )
                    $ini .= "ClearCacheMethod[]=" . $method . "\n";
            }
            else
            {
                $ini .= "# No method was chosen, so the default applies: the object, its parents\n";
                $ini .= "# and what relates to it.\n";
                $ini .= "# ClearCacheMethod[]=relating\n";
            }

            foreach ( $rule['depends'] as $depends )
                $ini .= "DependentClassIdentifier[]=" . $depends . "\n";

            if ( count( $rule['depends'] ) )
            {
                $ini .= "# Each of those is matched against the parents of the object being\n";
                $ini .= "# published, so this reaches a listing above it rather than beside it.\n";
            }

            $ini .= "MaxParents=0\n";
            $ini .= "# 0 means go all the way up. A number here stops the walk, which matters\n";
            $ini .= "# on a deep tree where publishing one page would otherwise clear a\n";
            $ini .= "# hundred caches.\n";
        }

        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * collect.ini: what happens when a visitor fills a form in.
     *
     * @param array $settings
     * @return string
     */
    protected static function collectIni( array $settings )
    {
        $ini  = self::iniHeader( $settings, 'Information collection' );
        $ini .= "# Everything here is matched on the content class identifier, so the same\n";
        $ini .= "# attributes behave differently depending on which class they are in.\n\n";

        $ini .= "[InfoSettings]\n";
        foreach ( $settings['forms'] as $form )
            $ini .= "TypeList[" . $form['class'] . "]=" . $form['type'] . "\n";

        $ini .= "\n[EmailSettings]\n";
        $ini .= "# Whether a submission is emailed as well as kept. The address comes from\n";
        $ini .= "# the attribute marked as the receiver, or from site.ini AdminEmail.\n";
        foreach ( $settings['forms'] as $form )
            $ini .= "SendEmailList[" . $form['class'] . "]=" . ( $form['mail'] ? 'enabled' : 'disabled' ) . "\n";

        $ini .= "\n[CollectionSettings]\n";
        $ini .= "# Whether somebody who is not logged in may submit at all. Off means a\n";
        $ini .= "# visitor is asked to log in first, which is right for some forms and the\n";
        $ini .= "# end of the others.\n";
        foreach ( $settings['forms'] as $form )
            $ini .= "CollectAnonymousDataList[" . $form['class'] . "]=enabled\n";

        $ini .= "\n# Whether one person may submit more than once. unique means one\n";
        $ini .= "# submission each, which is what a poll wants and what a contact form\n";
        $ini .= "# does not.\n";
        foreach ( $settings['forms'] as $form )
            $ini .= "CollectionUserDataList[" . $form['class'] . "]="
                  . ( $form['type'] === 'poll' ? 'unique' : 'multiple' ) . "\n";

        $ini .= "\n[DisplaySettings]\n";
        $ini .= "# Which template draws what the visitor sees afterwards. Looked for as\n";
        $ini .= "# templates/content/collectedinfo/<name>.tpl in the design.\n";
        foreach ( $settings['forms'] as $form )
            $ini .= "DisplayList[" . $form['class'] . "]="
                  . ( $form['type'] === 'poll' ? 'result' : 'thanks' ) . "\n";

        $ini .= "\n# What a visitor submits is stored against the object rather than in it, so\n";
        $ini .= "# it survives the content being edited and is not carried by a package.\n";
        $ini .= "# Whoever owns the site owns that data, and has to have decided what to do\n";
        $ini .= "# with it before the form is published rather than after.\n";
        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * workflow.ini: which operations a workflow may be bound to.
     *
     * @param array $settings
     * @return string
     */
    protected static function workflowIni( array $settings )
    {
        $ini  = self::iniHeader( $settings, 'Trigger operations' );
        $ini .= "[OperationSettings]\n";
        $ini .= "# Only operations listed here can be bound to in the admin. The rest are\n";
        $ini .= "# invisible there, however much code is behind them.\n";
        $ini .= "#\n";
        $ini .= "# Adding to the list rather than replacing it: a bare AvailableOperationList[]\n";
        $ini .= "# would unbind content_publish, and every workflow bound to it would stop.\n";

        foreach ( $settings['operations'] as $operation )
            $ini .= "AvailableOperationList[]=" . $operation . "\n";

        $ini .= "\n# Listing an operation makes it bindable and binds nothing. The binding is\n";
        $ini .= "# done in the admin, under Setup, and is a row in the database rather than\n";
        $ini .= "# a setting - so it does not travel with this extension.\n";
        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * The settings that apply to one siteaccess only.
     *
     * @param array $settings
     * @return array path to contents
     */
    protected static function siteaccessFiles( array $settings )
    {
        $byFile = array();

        foreach ( $settings['overrides'] as $override )
            $byFile[$override['ini']][$override['section']][] = $override;

        $files = array();

        foreach ( $byFile as $ini => $sections )
        {
            $contents = self::iniHeader( $settings, 'Settings for the ' . $settings['siteaccess'] . ' siteaccess' );
            $contents .= "# Read only when this extension is in ActiveAccessExtensions[] as well as\n";
            $contents .= "# ActiveExtensions[], and only for the " . self::iniValue( $settings['siteaccess'], 60 ) . " siteaccess.\n";

            foreach ( $sections as $section => $lines )
            {
                $contents .= "\n[" . $section . "]\n";

                foreach ( $lines as $line )
                    $contents .= $line['variable'] . "=" . $line['value'] . "\n";
            }

            $contents .= "\n*/ ?>\n";

            $files['settings/siteaccess/' . $settings['siteaccess'] . '/' . $ini . '.append.php'] = $contents;
        }

        return $files;
    }

    /**
     * Two ini files for the same file, joined into one.
     *
     * The roots topic and the events topic both write site.ini. Writing the
     * second over the first would lose the first silently, which is the sort of
     * thing a generator should not do to somebody.
     *
     * @param string $first
     * @param string $second
     * @return string
     */
    protected static function merged( $first, $second )
    {
        // Each carries the php wrapper and the closing comment. The join keeps
        // the head of the first and the body of the second.
        $tail = strpos( $second, "\n[" );

        if ( $tail === false )
            return $first;

        $body = substr( $second, $tail );
        $body = preg_replace( '#\n\*/ \?>\n?$#', '', $body );

        return preg_replace( '#\n\*/ \?>\n?$#', '', $first ) . "\n" . $body . "\n*/ ?>\n";
    }

    /**
     * site.ini: where else extensions may live.
     *
     * @param array $settings
     * @return string
     */
    protected static function rootsIni( array $settings )
    {
        $ini  = self::iniHeader( $settings, 'Additional extension roots' );
        $ini .= "[ExtensionSettings]\n";
        $ini .= "# extension/ is always the first root and is not named here. Each line\n";
        $ini .= "# below is another one, searched after it - and an extension of the same\n";
        $ini .= "# name in a later root shadows the one before it. That is how a package\n";
        $ini .= "# taken from elsewhere is forked without being edited, and also how one\n";
        $ini .= "# gets shadowed by accident.\n";

        foreach ( $settings['roots'] as $root )
            $ini .= "AdditionalExtensionDirectories[]=" . $root . "\n";

        $ini .= "\n# The directory has to exist before anything is found in it, and the\n";
        $ini .= "# autoload generator scans every root - so after adding one:\n";
        $ini .= "#\n";
        $ini .= "#     php bin/php/ezpgenerateautoloads.php\n";
        $ini .= "#\n";
        $ini .= "# No composer dump-autoload: moving a package between roots is a copy and\n";
        $ini .= "# nothing else.\n";
        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * What a root is for, left in it so the layout explains itself.
     *
     * @param array $settings
     * @param string $root
     * @return string
     */
    protected static function rootNotes( array $settings, $root )
    {
        $md  = "# " . $root . "\n\n";
        $md .= "An extension root, named in `site.ini [ExtensionSettings] AdditionalExtensionDirectories[]`\n";
        $md .= "by the " . $settings['title'] . " extension.\n\n";

        $md .= "## What goes in here\n\n";
        $md .= "Whatever this project wrote, as against whatever it took from elsewhere. The\n";
        $md .= "split is the point: which is which should be readable off the directory\n";
        $md .= "layout rather than off a list somebody has to maintain.\n\n";

        $md .= "## How it resolves\n\n";
        $md .= "`extension/` is searched first and this root after it, so an extension of the\n";
        $md .= "same name **here** wins. To fork a package without editing it:\n\n";
        $md .= "```\ncp -r extension/theirs " . $root . "/theirs\n```\n\n";
        $md .= "and change it here. Nothing else - no manifest, no autoload dump - and the\n";
        $md .= "original stays where it was, readable, for the next time it is compared.\n\n";
        $md .= "The same rule is how a package gets shadowed by accident, so a name that\n";
        $md .= "already exists in `extension/` is worth checking before it is used here.\n\n";

        $md .= "## After adding or moving anything\n\n";
        $md .= "```\nphp bin/php/ezpgenerateautoloads.php\nphp bin/php/ezcache.php --clear-all\n```\n\n";
        $md .= "The generator scans every configured root and writes the union of them to\n";
        $md .= "`var/autoload/`.\n\n";

        $md .= "## Reading it from code\n\n";
        $md .= "Never build a path out of `extension/` and a name. It is wrong the moment a\n";
        $md .= "second root exists:\n\n";
        $md .= "```php\n";
        $md .= "// Wrong, and was wrong quietly until this root appeared.\n";
        $md .= "\$path = 'extension/' . \$name . '/settings';\n\n";
        $md .= "// Right, whatever root it turns out to be in.\n";
        $md .= "\$path = eZExtension::extensionPath( \$name ) . '/settings';\n";
        $md .= "```\n";

        return $md;
    }

    /**
     * icon.ini: the extension whose icons are searched, and the theme.
     *
     * @param array $settings
     * @return string
     */
    protected static function iconIni( array $settings )
    {
        $ini  = self::iniHeader( $settings, 'Icon theme' );
        $ini .= "[ExtensionSettings]\n";
        $ini .= "# The extension whose icons/ directory is searched. Without this line the\n";
        $ini .= "# theme below is looked for in share/icons and not found.\n";
        $ini .= "IconExtensions[]=" . $settings['name'] . "\n\n";

        $ini .= "[IconSettings]\n";
        $ini .= "# Added to the search rather than made the current theme. Everything the\n";
        $ini .= "# site already draws keeps drawing, and anything this theme has is used in\n";
        $ini .= "# preference to the standard one.\n";
        $ini .= "AdditionalThemeList[]=" . $settings['theme'] . "\n\n";

        $ini .= "# To use it for everything instead, uncomment this - and be sure the theme\n";
        $ini .= "# is complete first, because the current theme is searched before the\n";
        $ini .= "# additional ones and anything it does not have falls through to\n";
        $ini .= "# StandardTheme.\n";
        $ini .= "# Theme=" . $settings['theme'] . "\n";
        $ini .= "\n*/ ?>\n";

        return $ini;
    }

    /**
     * The theme's own icon.ini, which is what says it is a theme.
     *
     * @param array $settings
     * @return string
     */
    protected static function themeIni( array $settings )
    {
        $ini  = "#?ini charset=\"utf-8\"?\n";
        $ini .= "# " . self::commentText( $settings['theme'] ) . " icon theme.\n";
        $ini .= "#\n";
        $ini .= "# Written by the " . static::wizardName() . " in the admin interface.\n";
        $ini .= "# This file is what makes the directory beside it a theme rather than a\n";
        $ini .= "# folder of images: the sizes below are the subdirectories searched, and a\n";
        $ini .= "# size that is not listed is never looked in.\n\n";

        $ini .= "[IconSettings]\n";
        $ini .= "Sizes[]\n";
        foreach ( $settings['sizes'] as $size )
            $ini .= "Sizes[" . $size['name'] . "]=" . $size['directory'] . "\n";

        $ini .= "\n# A size written as <width>x<height> gives the img tag its dimensions as\n";
        $ini .= "# well as naming the directory. A size named anything else names only the\n";
        $ini .= "# directory, and the image is drawn at whatever size it happens to be.\n";

        $ini .= "\n[ClassIcons]\n";
        $ini .= "# The icon used for a content class with no icon of its own. Without a\n";
        $ini .= "# default, a class this theme does not know draws nothing.\n";
        $ini .= "Default=mimetypes/unknown.png\n\n";
        $ini .= "# One line per content class identifier, naming a file inside each size\n";
        $ini .= "# directory:\n";
        $ini .= "# ClassMap[]\n";
        $ini .= "# ClassMap[article]=mimetypes/document.png\n";
        $ini .= "# ClassMap[folder]=filesystems/folder.png\n";

        $ini .= "\n[MimeIcons]\n";
        $ini .= "Default=mimetypes/binary.png\n";
        $ini .= "# MimeMap[]\n";
        $ini .= "# MimeMap[image]=mimetypes/image.png\n";
        $ini .= "# MimeMap[application/pdf]=mimetypes/pdf.png\n";

        return $ini;
    }

    /**
     * What belongs in one size directory.
     *
     * Written as a README rather than left empty, because an empty directory
     * does not survive being copied about and a theme with a missing size
     * directory simply finds nothing in it.
     *
     * @param array $settings
     * @param array $size
     * @return string
     */
    protected static function iconNotes( array $settings, array $size )
    {
        $md  = "# " . $settings['theme'] . " icons, " . $size['name'] . "\n\n";
        $md .= "Every icon this theme has at the **" . $size['name'] . "** size, in the layout\n";
        $md .= "the ini beside them expects:\n\n";
        $md .= "```\n";
        $md .= "icons/" . $settings['theme'] . "/" . $size['directory'] . "/mimetypes/*.png\n";
        $md .= "icons/" . $settings['theme'] . "/" . $size['directory'] . "/filesystems/*.png\n";
        $md .= "icons/" . $settings['theme'] . "/" . $size['directory'] . "/actions/*.png\n";
        $md .= "```\n\n";
        $md .= "The subdirectory is part of the name in `ClassMap[]` and `MimeMap[]`, so\n";
        $md .= "`ClassMap[article]=mimetypes/document.png` looks here for\n";
        $md .= "`mimetypes/document.png`.\n\n";

        $md .= "## What can be left out\n\n";
        $md .= "All of it. A theme with three icons in it works: anything it does not have\n";
        $md .= "falls through to the next theme and then to `share/icons`, and anything\n";
        $md .= "nothing has takes the `Default` from the ini. Nothing draws a broken image.\n\n";

        $md .= "This file is here so the directory survives being copied, committed and\n";
        $md .= "packaged. An empty directory does not, and a size directory that has gone\n";
        $md .= "is a size that silently finds nothing.\n";

        return $md;
    }

    /**
     * Reading these settings back, and writing an ini from a script.
     *
     * @param array $settings
     * @return string
     */
    protected static function examples( array $settings )
    {
        $php  = "<?php\n/**\n * " . $settings['title'] . " - worked examples.\n *\n";
        $php .= " * Not part of the extension: a file to read, and to copy lines out of.\n *\n";
        $php .= self::licenceNotice( $settings );
        $php .= " */\n\n";
        $php .= "// Nothing below runs on its own.\nreturn;\n\n";

        $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 Finding an extension, whatever root it is in ";
        $php .= str_repeat( "\xe2\x94\x80", 20 ) . "\n//\n";
        $php .= "// Building a path out of 'extension/' and a name was always a shortcut and\n";
        $php .= "// is now simply wrong: an extension can be in any configured root, and the\n";
        $php .= "// one that answers is the one in the last root that has it.\n\n";
        $php .= "\$path = eZExtension::extensionPath( 'my_extension' );   // false when there is none\n\n";
        $php .= "// Every root, in the order they are searched:\n";
        $php .= "print_r( eZExtension::extensionRootDirectories() );\n\n";
        $php .= "// The real directory name, which may differ from what was asked for on a\n";
        $php .= "// filesystem that does not care about case:\n";
        $php .= "echo eZExtension::extensionName( 'My_Extension' ), PHP_EOL;\n\n";
        $php .= "// Every active extension that has a given subdirectory - the shape almost\n";
        $php .= "// every handler lookup in the kernel is built on:\n";
        $php .= "print_r( eZExtension::expandedPathList( \$extensionList, 'datatypes' ) );\n\n\n";

        $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 Adding a root from code rather than from an ini ";
        $php .= str_repeat( "\xe2\x94\x80", 17 ) . "\n//\n";
        $php .= "// When the root depends on something an ini cannot know - which machine\n";
        $php .= "// this is, what a deployment put on disk - the list can be decided at\n";
        $php .= "// runtime instead. eZExtension::filterExtensionRootDirectories() is called\n";
        $php .= "// with the configured roots and its answer is what gets searched.\n";
        $php .= "//\n";
        $php .= "// It is a kernel override, which is the heaviest way to extend anything\n";
        $php .= "// here: nothing registers it by name, so two extensions overriding the same\n";
        $php .= "// class is a fight neither of them knows it is in. Worth it for this and\n";
        $php .= "// little else.\n\n\n";

        $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 Reading a setting " . str_repeat( "\xe2\x94\x80", 45 ) . "\n//\n";
        $php .= "\$ini = eZINI::instance( 'site.ini' );\n\n";
        $php .= "// hasVariable first, always. variable() on something that is not there is\n";
        $php .= "// an error in the log and a false you were not expecting.\n";
        $php .= "if ( \$ini->hasVariable( 'ExtensionSettings', 'ActiveExtensions' ) )\n";
        $php .= "    print_r( \$ini->variable( 'ExtensionSettings', 'ActiveExtensions' ) );\n\n";
        $php .= "// A whole section at once, as name to value:\n";
        $php .= "print_r( \$ini->group( 'ExtensionSettings' ) );\n\n\n";

        $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 Writing one, without ruining the file ";
        $php .= str_repeat( "\xe2\x94\x80", 26 ) . "\n//\n";
        $php .= "// What the settings editor in the admin does, and what an installer or an\n";
        $php .= "// upgrade script needs. Since 6.0 a direct access write keeps the comments\n";
        $php .= "// and the ordering of the file it edits, so the change can still be read by\n";
        $php .= "// whoever has to maintain it afterwards.\n\n";
        $php .= "// directAccess true: this one file, not the merged view of every file that\n";
        $php .= "// contributes to the setting. Writing through the merged view would put the\n";
        $php .= "// whole resolved configuration into one override, which is how a site ends\n";
        $php .= "// up with settings nobody chose.\n";
        $php .= "\$ini = new eZINI( 'site.ini.append.php', 'settings/override', null, false, null, true );\n\n";
        $php .= "\$ini->setVariable( 'SiteSettings', 'SiteName', 'A new name' );\n";
        $php .= "\$ini->save();\n\n";
        $php .= "// An array setting is set whole, not appended to:\n";
        $php .= "\$ini->setVariable( 'ExtensionSettings', 'ActiveExtensions',\n";
        $php .= "                   array( 'ezjscore', '" . self::phpString( $settings['name'] ) . "' ) );\n";
        $php .= "\$ini->save();\n\n";
        $php .= "// Then the caches, or nothing reads the change until they expire:\n";
        $php .= "eZCache::clearByID( array( 'ini' ) );\n\n\n";

        if ( !empty( $settings['parts']['icons'] ) )
        {
            $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 Using an icon " . str_repeat( "\xe2\x94\x80", 49 ) . "\n//\n";
            $php .= "// In a template, which is where these are nearly always wanted:\n";
            $php .= "//\n";
            $php .= "//     {\$node.object.content_class.identifier|class_icon( small )}\n";
            $php .= "//     {\$file.mime_type|mimetype_icon( normal )}\n";
            $php .= "//\n";
            $php .= "// The theme in this extension is searched before share/icons, and a name\n";
            $php .= "// it does not have falls through rather than breaking the page.\n\n\n";
        }

        $php .= "// \xe2\x94\x80\xe2\x94\x80\xe2\x94\x80 When a change does nothing " . str_repeat( "\xe2\x94\x80", 37 ) . "\n//\n";
        $php .= "// Settings are cached compiled. Three things, in this order:\n";
        $php .= "//\n";
        $php .= "//   1. The extension is in ActiveExtensions[].\n";
        $php .= "//   2. For anything under settings/siteaccess/, it is in\n";
        $php .= "//      ActiveAccessExtensions[] as well. Being active is not enough.\n";
        $php .= "//   3. The caches are cleared.\n";
        $php .= "//\n";
        $php .= "//      php bin/php/ezcache.php --clear-all\n";

        return $php;
    }

    // ── Documentation ────────────────────────────────────────────────────────

    /**
     * What each setting does and what has to be cleared before it takes effect.
     *
     * @param array $settings
     * @param array $paths
     * @return string
     */
    protected static function readme( array $settings, array $paths = array() )
    {
        $topics = self::topics();
        $chosen = self::chosenTopics( $settings );

        $readme  = "# " . $settings['title'] . "\n\n" . $settings['summary'] . "\n\n";
        $readme .= "An extension that is mostly settings. Nothing here is hard; all of it is in a\n";
        $readme .= "shape nobody remembers.\n\n";

        $readme .= "## Switching it on\n\n";
        $readme .= "1. Put this directory in `extension/" . $settings['name'] . "`.\n";
        $readme .= "2. Add it to `settings/override/site.ini.append.php`:\n\n";
        $readme .= "```\n" . self::activation( $settings ) . "\n```\n\n";
        $readme .= "3. Clear the caches:\n\n```\nphp bin/php/ezcache.php --clear-all\n```\n\n";

        if ( in_array( 'event', $chosen, true ) )
            $readme .= "4. Regenerate the autoloads, or the listener class is never found:\n\n"
                     . "```\nphp bin/php/ezpgenerateautoloads.php --extension\n```\n\n";

        $readme .= "## What it says\n\n";

        foreach ( $chosen as $key )
        {
            $readme .= "### " . $topics[$key]['label'] . "\n\n";
            $readme .= $topics[$key]['what'] . "\n\n";
            $readme .= "*" . $topics[$key]['note'] . "*\n\n";

            switch ( $key )
            {
                case 'image':
                    $readme .= "| Alias | Filters |\n| --- | --- |\n";
                    foreach ( $settings['aliases'] as $alias )
                    {
                        $filters = array();
                        foreach ( $alias['filters'] as $filter )
                            $filters[] = '`' . $filter['name'] . ( $filter['args'] !== '' ? '=' . $filter['args'] : '' ) . '`';

                        $readme .= "| `" . $alias['name'] . "` | " . ( $filters ? implode( ', ', $filters ) : 'none' ) . " |\n";
                    }
                    $readme .= "\nIn a template:\n\n```\n{\$node.data_map.image.content["
                             . $settings['aliases'][0]['name'] . "].full_path|ezroot}\n```\n\n";
                    break;

                case 'event':
                    $events = self::events();
                    $readme .= "| Event | Kind | Method |\n| --- | --- | --- |\n";
                    foreach ( $settings['events'] as $event )
                        $readme .= "| `" . $event . "` | " . $events[$event]['kind'] . " | `"
                                 . $settings['class'] . "::" . self::methodFor( $event ) . "` |\n";
                    $readme .= "\n";
                    break;

                case 'viewcache':
                    $readme .= "| Content class | Also clears |\n| --- | --- |\n";
                    foreach ( $settings['rules'] as $rule )
                        $readme .= "| `" . $rule['class'] . "` | "
                                 . ( $rule['methods'] ? '`' . implode( '`, `', $rule['methods'] ) . '`' : 'the default' )
                                 . ( $rule['depends'] ? ', through `' . implode( '`, `', $rule['depends'] ) . '`' : '' )
                                 . " |\n";
                    $readme .= "\n";
                    break;

                case 'collect':
                    $readme .= "| Content class | Type | Emailed |\n| --- | --- | --- |\n";
                    foreach ( $settings['forms'] as $form )
                        $readme .= "| `" . $form['class'] . "` | " . $form['type'] . " | "
                                 . ( $form['mail'] ? 'yes' : 'no' ) . " |\n";
                    $readme .= "\n";
                    break;

                case 'trigger':
                    $readme .= "Bindable: `" . implode( '`, `', $settings['operations'] ) . "`\n\n";
                    break;

                case 'siteaccess':
                    $readme .= "For the `" . $settings['siteaccess'] . "` siteaccess:\n\n";
                    $readme .= "| File | Section | Setting |\n| --- | --- | --- |\n";
                    foreach ( $settings['overrides'] as $override )
                        $readme .= "| `" . $override['ini'] . "` | `" . $override['section'] . "` | `"
                                 . $override['variable'] . "=" . $override['value'] . "` |\n";
                    $readme .= "\n";
                    break;
            }
        }

        if ( count( $paths ) )
        {
            $readme .= "## What is in here\n\n```\n";
            foreach ( $paths as $path )
                $readme .= $path . "\n";
            $readme .= "```\n";
        }

        return $readme;
    }
}
}

require_once 'kernel/setup/expextensionwizard.php';
require_once 'kernel/setup/expradsurvey.php';


?>

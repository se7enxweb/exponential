<?php
/**
 * File containing the expVelocityDeploy class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Everything a PHP code change needs before it is live, in the one order that
 * works: exp:velocity deploy.
 *
 * By hand this was six commands and a dozen cache clears, and the order is not
 * a detail. The caches that hold rendered output -- the content view cache,
 * the HTTP cache, template blocks, Velocity's response cache -- are cleared
 * only after PHP-FPM has been reloaded and Velocity restarted. Cleared before,
 * every page requested in between is rendered by the old code and cached
 * again, and the change looks as if it had not worked.
 *
 * The caches are cleared only when something they hold can have changed since the last
 * deploy that passed (cachePlan(), changes()): the INI caches when settings changed; the
 * compiled templates when templates or the template engines' code changed; translations
 * when translations changed; the override and design caches when templates or settings
 * changed; the caches of rendered output (content, exphttpcache, template-block,
 * Velocity's response cache) when templates, design files, settings or translations
 * changed. A deploy of PHP classes only keeps them, so the first visitors after it do not
 * wait for every page to be rendered again. --clear-content clears the caches of rendered
 * output anyway, --all-caches every cache; without a record of the last deploy (the first
 * one, or the marker removed) every cache is cleared, as before.
 *
 *   1  extension autoloads             bin/php/ezpgenerateautoloads.php -e
 *   2  kernel autoloads (--kernel)     bin/php/ezpgenerateautoloads.php -k, kernel/ and lib/ only
 *  2a  override autoloads              bin/php/ezpgenerateautoloads.php -o (active extensions only), then
 *                                      bin/php/autoloadoverrides.php check --quick: a FAIL stops the
 *                                      deploy, a warning does not (SKIP when
 *                                      EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE is off)
 *   3  INI caches                      bin/php/ezcache.php --clear-tag=ini; its last item,
 *                                      kernelservices, compiles the kernel service
 *                                      container again (exp:services:compile)
 *   4  template, template-override, translation and design_base caches,
 *      one id per call
 *  4a  pending migrations (--migrate, or [DeploySettings] Migrate=enabled):
 *      bin/php/expmigrationmigrate.php --apply; a run that fails stops the
 *      deploy before PHP-FPM or Velocity runs the new code
 *   5  engine archive                  bin/php/phar.php build: rebuilt only when a file
 *                                      in kernel/, lib/ or autoload/ changed, and
 *                                      every file parsed first
 *   6  PHP-FPM                         wait until its OPcache has revalidated the files
 *                                      (no reload, see fpmRevalidateWait()), or
 *                                      systemctl reload <[DeploySettings] PhpFpmService>
 *   7  restart Velocity                bin/php/velocity.php restart
 *  7a  restart the other Velocity     systemctl restart <service>, once per systemd service running a
 *      servers serving this            Velocity server whose enabled site (sites-enabled of /etc/vc or
 *      installation                    /etc/qbix) or --root is this installation (velocitySites()),
 *                                      then wait until it answers; SKIP where there is none
 *   8  ezjscore-packer (--packer), then the content, exphttpcache and
 *      template-block caches, one id per call: the packer first, so no cached
 *      page keeps the names of packed files it removed
 *   9  Velocity's response cache
 *  9a  the help index: bin/php/exphelp.php index --no-images (what changed in
 *      the documentation; a failure does not stop the deploy)
 *  10  the help content cache, one step per siteaccess that shows the help:
 *      bin/php/exphelpcontent.php cache -s <siteaccess> (SKIP where help
 *      content is not installed)
 *  11  warm-up: [DeploySettings] WarmUpURL[] requested once each, in the
 *      background
 *
 * The first step that fails stops the run, and nothing after it is done: a
 * kernel file that does not parse stops it before PHP-FPM or Velocity is
 * touched, and a restart that did not come up leaves every cache as it was.
 *
 * @package kernel
 */
class expVelocityDeploy
{
    /** @var expVelocity */
    protected $velocity;

    /** @var array */
    protected $options;

    /** @var callable|null called with each finished step */
    protected $printer;

    /** @var string */
    protected $root;

    /**
     * @param expVelocity $velocity the engine to restart
     * @param array $options kernel, autoload, fpm, velocity (bool, default:
     *        kernel false, the others true), dry-run, rebuild-phar, packer,
     *        fpm-reload (bool: reload PHP-FPM even when its OPcache revalidates),
     *        engine (string, passed on to the restart), migrate (bool, or null for
     *        [DeploySettings] Migrate), assets-only (bool: see assetsOnlySteps()), purge-host (string: the host
     *        whose changed design files --assets-only purges at the edge; default the host of SiteURL)
     * @param callable|null $printer function( array $step, int $number, int $count )
     */
    public function __construct( expVelocity $velocity, array $options = array(), $printer = null )
    {
        $this->velocity = $velocity;
        $this->options = $options + array(
            'kernel' => false, 'autoload' => true, 'fpm' => true, 'velocity' => true,
            'dry-run' => false, 'rebuild-phar' => false, 'packer' => false, 'engine' => '',
            'fpm-reload' => false, 'clear-content' => false, 'all-caches' => false,
            'migrate' => null, 'assets-only' => false, 'purge-host' => '',
        );
        $this->printer = $printer;
        $this->root = rtrim( eZSys::rootDir(), '/' );
        if ( $this->root === '' )
            $this->root = getcwd();
    }

    /**
     * The steps of this run, in order, each with what it would do.
     *
     * @return array of array( id, label, command (for a person to read),
     *         skip (reason, or ''), run (callable returning array( ok, message )) )
     */
    public function steps()
    {
        if ( !empty( $this->options['assets-only'] ) )
            return $this->assetsOnlySteps();

        $steps = array();
        $php = array( PHP_BINARY );
        $noAutoload = empty( $this->options['autoload'] ) ? 'skipped (--no-autoload)' : '';

        $steps[] = $this->commandStep( 'autoload-extensions', 'extension autoloads',
            array( 'bin/php/ezpgenerateautoloads.php', '-e', '-q' ), $noAutoload, 'var/autoload/ezp_extension.php' );

        if ( !empty( $this->options['kernel'] ) )
            $steps[] = $this->commandStep( 'autoload-kernel', 'kernel autoloads (kernel/ and lib/)',
                array( 'bin/php/ezpgenerateautoloads.php', '-k', '-q', '--exclude=' . implode( ',', $this->kernelExcludes() ) ),
                $noAutoload, 'autoload/ezp_kernel.php' );

        // The overrides of the active extensions (kernel, Composer and other extensions' classes), after the kernel
        // array they are compared with, then the doctor: a FAIL stops the deploy, a skipped copy or a replaced file
        // that changed is a warning in its output and never stops it
        $noOverrides = $noAutoload !== '' ? $noAutoload : ( self::overridesEnabled() ? '' : 'overrides off (EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE in config.php)' );
        $steps[] = $this->commandStep( 'autoload-overrides', 'override autoloads (active extensions)',
            array( 'bin/php/ezpgenerateautoloads.php', '-o', '-q' ), $noOverrides, 'var/autoload/ezp_override.php' );
        $steps[] = $this->overridesCheckStep( $noOverrides );

        $plan = $this->cachePlan();
        $ini = $this->commandStep( 'ini', 'INI caches',
            array( 'bin/php/ezcache.php', '--clear-tag=ini', '--allow-root-user' ) );
        $steps[] = $this->planned( $ini, $plan['ini'] );
        // design_base: the list of design directories, which keeps the
        // extensions active when it was written; without it a newly activated
        // extension's templates are not found.
        foreach ( array( 'template', 'template-override', 'translation', 'design_base' ) as $id )
            $steps[] = $this->planned( $this->cacheStep( $id ), $plan[$id] );
        // --caches: the other caches a migration run touched (image, user_info_cache ...), by id or tag of ezcache
        foreach ( $this->extraCacheSteps() as $step )
            $steps[] = $step;

        // --migrate: the pending migrations, with the new code on disk and before the web server runs it
        $steps[] = $this->migrateStep();

        $steps[] = $this->archiveStep();
        $steps[] = $this->fpmStep();
        $steps[] = $this->velocityStep();
        $steps[] = $this->sitesStep();

        // --packer: the packed scripts and styles first, then every cache that names packed files (content,
        // exphttpcache, template-block, and Velocity's response cache after them). A page rendered between a
        // content clear and the packer clear was cached with the old file names, which the packer clear then
        // removed: the page loaded scripts and styles that answer 404 until the content cache was cleared again.
        // plan() clears them whenever --packer is given, even when no template changed: a kept page would name
        // packed files that are gone.
        // ezcache.php --clear-id=ezjscore-packer now clears those three itself right after the packer
        // (eZCache::withFollowingIDs()); the steps stay, so the deploy reports them, and clearing twice is cheap.
        $ids = array();
        if ( !empty( $this->options['packer'] ) )
            $ids[] = 'ezjscore-packer';
        $ids[] = 'content';
        $ids[] = 'exphttpcache';
        $ids[] = 'template-block';
        foreach ( $ids as $id )
            $steps[] = $id === 'ezjscore-packer' ? $this->cacheStep( $id ) : $this->planned( $this->cacheStep( $id ), $plan['rendered'] );

        $velocity = $this->velocity;
        $steps[] = $this->planned( array(
            'id' => 'velocity-cache', 'label' => 'Velocity response cache',
            'command' => 'exp:velocity cache clear --apply', 'skip' => '',
            'run' => function () use ( $velocity ) {
                $r = $velocity->clearCache();
                return array( $r['ok'], $r['message'] );
            },
        ), $plan['rendered'] );

        $steps[] = $this->helpIndexStep();

        foreach ( $this->helpCacheSteps() as $step )
            $steps[] = $step;

        $steps[] = $this->languageCacheStep();

        $steps[] = $this->warmUpStep();

        return $steps;
    }

    /** File types served as they are from a design directory, under an address that does not change with them */
    const ASSET_EXTENSIONS = array( 'css', 'js', 'mjs', 'map', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico',
                                    'woff', 'woff2', 'ttf', 'otf', 'eot', 'json', 'txt', 'xml', 'webmanifest' );

    /** The most changed design files --assets-only purges by address; with more it purges none and says so */
    const ASSET_PURGE_LIMIT = 300;

    /**
     * exp:velocity deploy --assets-only, for a change of style sheets, scripts, images or fonts only: no autoloads,
     * no INI, template or translation caches, no PHP-FPM or Velocity restart, and none of the caches of rendered
     * pages (content, exphttpcache, Velocity's response cache), so no visitor waits for a page to be rendered again
     * and the edge cache keeps its pages.
     *
     *   1  ezjscore-packer, without the caches that follow it (ezcache.php --no-following): the packed files older
     *      than ezjscore.ini [Packer] ClearGracePeriod. Packed files are named by their sources' content
     *      (ezjscPacker::cacheFileName()), so a changed source gets a new name anyway and the pages cached before
     *      still find the files they name.
     *   2  template-block: the cached page layouts that name the packed files, so new pages name the new ones
     *   3  the edge: each changed design file (ASSET_EXTENSIONS, below design/ or extension/<x>/design/, changed
     *      since the last deploy or --assets-only run) purged by its address through
     *      xsh network:cloudflare:purge --if-configured <host> <uri>..., never the whole site. SKIP without xsh,
     *      without a record of an earlier deploy, or with more than ASSET_PURGE_LIMIT files.
     *
     * Templates are not deployed this way: a changed .tpl needs the full deploy.
     *
     * @return array
     */
    public function assetsOnlySteps()
    {
        $steps = array();
        $packer = $this->commandStep( 'cache-ezjscore-packer', 'ezjscore-packer cache (older than the grace period, no following caches)',
            array( 'bin/php/ezcache.php', '--clear-id=ezjscore-packer', '--no-following', '--allow-root-user' ) );
        $packer['dry'] = function () { return 'packed files are named by content; the pages that name them are kept'; };
        $steps[] = $packer;
        $steps[] = $this->cacheStep( 'template-block' );
        $steps[] = $this->assetPurgeStep();
        return $steps;
    }

    /**
     * The start of the last deploy or --assets-only run that passed, or null when there is none on record.
     *
     * @return int|null
     */
    public function assetsSince()
    {
        $since = null;
        foreach ( array( 'last', 'last-assets' ) as $name )
        {
            $record = $this->markers()->read( $name );
            if ( is_array( $record ) && isset( $record['started'] ) && is_numeric( $record['started'] ) )
                $since = max( (int)$since, (int)$record['started'] );
        }
        return $since;
    }

    /**
     * The addresses to purge for changed files below the root: design files of ASSET_EXTENSIONS only, each once,
     * as /<path>. Packed files (var/.../cache/public) carry their content in the name and are never listed. Pure.
     *
     * @param string[] $files paths below the root
     * @return string[]
     */
    public static function assetPurgeURIs( array $files )
    {
        $uris = array();
        foreach ( $files as $file )
        {
            $file = ltrim( str_replace( '\\', '/', (string)$file ), '/' );
            if ( !preg_match( '#^(extension/[^/]+/)?design/[^/]+/#', $file ) )
                continue;
            $extension = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
            if ( !in_array( $extension, self::ASSET_EXTENSIONS, true ) )
                continue;
            $uri = '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $file ) ) );
            if ( !in_array( $uri, $uris, true ) )
                $uris[] = $uri;
        }
        return $uris;
    }

    /**
     * The host --assets-only purges: purge-host, else the host of site.ini [SiteSettings] SiteURL.
     *
     * @return string '' when none is known
     */
    public function purgeHost()
    {
        $host = trim( (string)$this->options['purge-host'] );
        if ( $host === '' && class_exists( 'eZINI' ) )
        {
            $url = trim( (string)eZINI::instance()->variable( 'SiteSettings', 'SiteURL' ) );
            $host = (string)parse_url( ( strpos( $url, '://' ) === false ? 'http://' : '' ) . $url, PHP_URL_HOST );
        }
        return strtolower( $host );
    }

    /**
     * The xsh program, when this server has it: velocity.ini [DeploySettings] XshBinary, else /usr/local/bin/xsh or
     * /usr/bin/xsh.
     *
     * @return string '' without one
     */
    public function xshBinary()
    {
        $candidates = array();
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'velocity.ini' );
            if ( $ini->hasVariable( 'DeploySettings', 'XshBinary' ) )
                $candidates[] = trim( (string)$ini->variable( 'DeploySettings', 'XshBinary' ) );
        }
        $candidates[] = '/usr/local/bin/xsh';
        $candidates[] = '/usr/bin/xsh';
        foreach ( $candidates as $candidate )
            if ( $candidate !== '' && @is_executable( $candidate ) )
                return $candidate;
        return '';
    }

    /**
     * The edge step of --assets-only (assetsOnlySteps(), step 3).
     *
     * @return array
     */
    protected function assetPurgeStep()
    {
        $step = array( 'id' => 'edge-purge', 'label' => 'edge purge of the changed design files', 'skip' => '',
                       'command' => 'xsh network:cloudflare:purge --if-configured <host> <uri>...' );
        $since = $this->assetsSince();
        $host = $this->purgeHost();
        $xsh = $this->xshBinary();
        if ( $xsh === '' )
            $step['skip'] = 'skipped: no xsh on this server';
        elseif ( $host === '' )
            $step['skip'] = 'skipped: no host (--purge-host, or site.ini [SiteSettings] SiteURL)';
        elseif ( $since === null )
            $step['skip'] = 'skipped: no record of an earlier deploy, so what changed is not known';
        if ( $step['skip'] !== '' )
            return $step;

        $uris = self::assetPurgeURIs( self::changedFiles( $this->root, self::WATCHED['templates'], $since, self::ASSET_PURGE_LIMIT + 1000 ) );
        if ( !$uris )
        {
            $step['skip'] = 'nothing to purge: no design file changed since ' . date( 'Y-m-d H:i:s', $since );
            return $step;
        }
        if ( count( $uris ) > self::ASSET_PURGE_LIMIT )
        {
            $step['skip'] = 'skipped: ' . count( $uris ) . ' changed design files, more than ' . self::ASSET_PURGE_LIMIT
                          . '; purge by hand if they must reach the edge before it expires them';
            return $step;
        }
        $command = array_merge( array( $xsh, 'network:cloudflare:purge', '--if-configured', '--from=exp:velocity-deploy', $host ), $uris );
        $step['command'] = 'xsh network:cloudflare:purge --if-configured ' . $host . ' (' . count( $uris ) . ' addresses)';
        $step['dry'] = function () use ( $uris ) { return implode( ' ', array_slice( $uris, 0, 10 ) ) . ( count( $uris ) > 10 ? ' ...' : '' ); };
        $self = $this;
        $step['run'] = function () use ( $self, $command, $uris ) {
            list( $code, $output ) = $self->runCommand( $command );
            $tail = trim( implode( ' ', array_slice( $output, -2 ) ) );
            return array( $code === 0, count( $uris ) . ' addresses' . ( $tail !== '' ? ': ' . $tail : '' ) );
        };
        return $step;
    }

    /** The kinds of files a deploy looks at, and the paths below the root they are found in. */
    const WATCHED = array(
        'templates'     => array( 'design', 'extension/*/design' ),
        'settings'      => array( 'settings', 'extension/*/settings' ),
        'translations'  => array( 'share/translations', 'extension/*/translations' ),
        // the template engines and the operator registrations, whose code a compiled template can hold
        'template code' => array( 'lib/eztemplate', 'lib/smarty', 'lib/twig', 'lib/templatebridge', 'kernel/common', 'extension/*/autoloads' ),
    );

    /** @var array|null see changes() */
    protected $changes = null;

    /**
     * The marker of the last deploy that passed: var/cache/velocity-deploy/last.json, with the time it started.
     *
     * @return expVelocityMarkers
     */
    public function markers()
    {
        return new expVelocityMarkers( $this->root . '/var/cache/velocity-deploy' );
    }

    /**
     * What changed since the last deploy that passed: per kind of WATCHED (templates, settings, translations, template
     * code), up to three files whose modification time is not older than the start of that deploy.
     *
     * @return array known (bool: a last deploy is on record), since (its start, a Unix time, or null), changed (kind =>
     *         list of paths below the root; a kind with no change is not listed)
     */
    public function changes()
    {
        if ( $this->changes !== null )
            return $this->changes;
        $last = $this->markers()->read( 'last' );
        $since = is_array( $last ) && isset( $last['started'] ) && is_numeric( $last['started'] ) ? (int)$last['started'] : null;
        $changed = array();
        if ( $since !== null )
        {
            foreach ( self::WATCHED as $kind => $patterns )
            {
                $files = self::changedFiles( $this->root, $patterns, $since, 3 );
                if ( $files )
                    $changed[$kind] = $files;
            }
        }
        return $this->changes = array( 'known' => $since !== null, 'since' => $since, 'changed' => $changed );
    }

    /**
     * Files below the given paths (globs below the root) modified at or after $since.
     *
     * @param string $root
     * @param array $patterns
     * @param int $since Unix time
     * @param int $limit stop after this many
     * @return array paths below the root
     */
    public static function changedFiles( $root, array $patterns, $since, $limit = 3 )
    {
        $found = array();
        foreach ( $patterns as $pattern )
        {
            foreach ( (array)glob( $root . '/' . $pattern, GLOB_ONLYDIR ) as $dir )
            {
                if ( !is_string( $dir ) || !is_dir( $dir ) )
                    continue;
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS ),
                    RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
                foreach ( $files as $file )
                {
                    if ( $file->isFile() && $file->getMTime() >= $since )
                    {
                        $found[] = str_replace( DIRECTORY_SEPARATOR, '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
                        if ( count( $found ) >= $limit )
                            return $found;
                    }
                }
            }
        }
        return $found;
    }

    /**
     * Which caches this deploy clears, and why: for each, '' (cleared) or the reason it is kept.
     *
     * @return array ini, template, template-override, translation, design_base, rendered (content, exphttpcache,
     *         template-block and Velocity's response cache) => array( clear (bool), why (string) )
     */
    public function cachePlan()
    {
        return self::plan( $this->changes(), $this->options );
    }

    /**
     * The decision of cachePlan(), from what changed and the options.
     *
     * @param array $changes as changes() gives them
     * @param array $options kernel, clear-content, all-caches
     * @return array
     */
    public static function plan( array $changes, array $options )
    {
        $changed = isset( $changes['changed'] ) ? $changes['changed'] : array();
        $since = !empty( $changes['since'] ) ? date( 'Y-m-d H:i:s', (int)$changes['since'] ) : '';
        $why = function ( array $kinds ) use ( $changed ) {
            $parts = array();
            foreach ( $kinds as $kind )
                if ( isset( $changed[$kind] ) )
                    $parts[] = $kind . ' changed (' . implode( ', ', $changed[$kind] ) . ( count( $changed[$kind] ) >= 3 ? ' ...' : '' ) . ')';
            return implode( '; ', $parts );
        };
        $decide = function ( array $kinds, $keptWhat, array $extra = array() ) use ( $changes, $options, $since, $why ) {
            if ( !empty( $options['all-caches'] ) )
                return array( true, 'cleared: --all-caches' );
            if ( empty( $changes['known'] ) )
                return array( true, 'cleared: no record of an earlier deploy (var/cache/velocity-deploy/last.json)' );
            foreach ( $extra as $option => $reason )
                if ( !empty( $options[$option] ) )
                    return array( true, 'cleared: ' . $reason );
            $reason = $why( $kinds );
            if ( $reason !== '' )
                return array( true, 'cleared: ' . $reason );
            return array( false, 'kept: no ' . $keptWhat . ' changed since the last deploy (' . $since . ')' );
        };
        $plan = array(
            'ini'               => $decide( array( 'settings' ), 'settings', array( 'kernel' => '--kernel (a class added or renamed)' ) ),
            'template'          => $decide( array( 'templates', 'template code' ), 'template or template engine code' ),
            'template-override' => $decide( array( 'templates', 'settings' ), 'template or settings' ),
            'translation'       => $decide( array( 'translations' ), 'translation' ),
            'design_base'       => $decide( array( 'templates', 'settings' ), 'template or settings' ),
            'rendered'          => $decide( array( 'templates', 'settings', 'translations' ), 'template, design file, settings or translation',
                                            array( 'clear-content' => '--clear-content',
                                                   // the packed files a cached page names are cleared: so is the page
                                                   'packer' => '--packer (cached pages name the packed scripts and styles)' ) ),
        );
        // --caches: the caches a migration run touched (expMigrationAfterRun), cleared whatever files changed
        $asked = self::cacheList( isset( $options['caches'] ) ? $options['caches'] : array() );
        $groups = array( 'ini' => array( 'ini', 'global_ini', 'tag:ini' ), 'template' => array( 'template' ), 'template-override' => array( 'template-override' ),
                         'translation' => array( 'translation' ), 'design_base' => array( 'design_base' ),
                         'rendered' => array( 'content', 'exphttpcache', 'template-block' ) );
        foreach ( $groups as $key => $names )
        {
            $hit = array_values( array_intersect( $names, $asked ) );
            if ( $hit && !$plan[$key][0] )
                $plan[$key] = array( true, 'cleared: --caches (' . implode( ', ', $hit ) . ')' );
        }
        return $plan;
    }

    /**
     * The names of --caches: a comma-separated text or a list, trimmed, each once. Pure.
     *
     * @param string|string[] $caches
     * @return string[]
     */
    public static function cacheList( $caches )
    {
        $list = array();
        foreach ( is_array( $caches ) ? $caches : explode( ',', (string)$caches ) as $name )
        {
            $name = trim( (string)$name );
            if ( $name !== '' && !in_array( $name, $list, true ) )
                $list[] = $name;
        }
        return $list;
    }

    /**
     * A cache step as the plan has it: kept (SKIP with the reason) or cleared (the reason in the dry run).
     *
     * @param array $step
     * @param array $decision array( clear, why )
     * @return array
     */
    protected function planned( array $step, array $decision )
    {
        list( $clear, $why ) = $decision;
        if ( !$clear )
        {
            if ( $step['skip'] === '' )
                $step['skip'] = $why . '; --clear-content or --all-caches clears it';
            return $step;
        }
        if ( !isset( $step['dry'] ) )
            $step['dry'] = function () use ( $why ) { return $why; };
        return $step;
    }

    /**
     * The help content cache (expHelpContentRepository): ./console exp:help:content cache -s <siteaccess> for each
     * siteaccess that shows the help (expHelpContentRepository::siteAccessesToFill(): exphelp.ini [ContentSettings]
     * CacheSiteAccessList[] and those that have used the cache), after the caches are cleared, so no visitor waits for
     * the help objects to be read. Only what changed is read when the cache is there. A siteaccess without help
     * content is a SKIP.
     *
     * @return array list of steps
     */
    protected function helpCacheSteps()
    {
        $siteaccesses = array();
        $why = '';
        try
        {
            if ( !class_exists( 'expHelpContentRepository' ) || !method_exists( 'expHelpContentRepository', 'siteAccessesToFill' ) )
                $why = 'no help content in this version';
            else
                $siteaccesses = expHelpContentRepository::siteAccessesToFill();
        }
        catch ( Exception $e )
        {
            $why = 'the siteaccesses could not be read: ' . $e->getMessage();
        }
        if ( !$siteaccesses )
            return array( array( 'id' => 'help-cache', 'label' => 'help content cache', 'command' => 'exp:help:content cache',
                                 'skip' => $why !== '' ? $why : 'no siteaccess has shown help content yet (exphelp.ini [ContentSettings] CacheSiteAccessList[])',
                                 'run' => function () { return array( null, '' ); } ) );
        $steps = array();
        $self = $this;
        foreach ( $siteaccesses as $siteaccess )
        {
            $args = array( 'bin/php/exphelpcontent.php', 'cache', '-s', $siteaccess, '--allow-root-user', '--no-colors' );
            $steps[] = array(
                'id' => 'help-cache-' . $siteaccess, 'label' => 'help content cache (' . $siteaccess . ')', 'skip' => '',
                'command' => 'php ' . implode( ' ', $args ),
                'dry' => function () use ( $args ) { return 'php ' . implode( ' ', $args ); },
                'run' => function () use ( $self, $args ) {
                    list( $code, $output ) = $self->runCommand( array_merge( array( PHP_BINARY ), $args ) );
                    $tail = trim( implode( ' ', array_slice( $output, -1 ) ) );
                    if ( $code !== 0 || preg_match( '/(Fatal error|Exception|Parse error)/', implode( "\n", $output ) ) )
                        return array( false, 'exit ' . $code . ( $tail !== '' ? ': ' . $tail : '' ) );
                    // help content not installed or switched off there
                    if ( strpos( $tail, 'SKIP:' ) === 0 )
                        return array( null, substr( $tail, 6 ) );
                    return array( true, $tail );
                },
            );
        }
        return $steps;
    }

    /**
     * The interface language caches (expUISwitchLanguageCatalogue, expI18nFallbackReport: the coverage of every
     * translation, which Setup > Interface languages and the language choice show): ./console exp:i18n fallbacks
     * builds what changed since they were written, the translations a landing changed, so no visitor waits for it.
     * They are no cache a deploy clears; without changed translations this takes a moment. A failure is reported
     * and does not stop the deploy: the page builds them itself.
     *
     * @return array
     */
    protected function languageCacheStep()
    {
        return self::nonFatalCommandStep( 'language-cache', 'interface language caches',
            array( 'bin/php/console', 'exp:i18n', 'fallbacks', '--only=own', '--allow-root-user', '--no-colors' ),
            'built', 'the page builds them itself' );
    }

    /**
     * The help index (expHelpDocumentIndex) of every documentation language, and its search index: ./console
     * exp:help index builds what a landing changed (doc/ and the extensions' doc/), so the first help page after the
     * deploy shows the new pages at once. A help page never waits for it (it answers from the older index and builds
     * in the background), so a failure is reported and does not stop the deploy.
     *
     * @return array
     */
    protected function helpIndexStep()
    {
        $step = $this->nonFatalCommandStep( 'help-index', 'help index',
            array( 'bin/php/exphelp.php', 'index', '--no-images', '--allow-root-user', '--no-colors' ),
            'built', 'a help page builds it in the background' );
        if ( !is_file( $this->root . '/bin/php/exphelp.php' ) )
            $step['skip'] = 'no help system in this version';
        return $step;
    }

    /**
     * A step that runs a console command whose failure does not stop the deploy (the page does the work itself).
     *
     * @param string $id
     * @param string $label
     * @param string[] $args
     * @param string $done the message of a success
     * @param string $fallback what happens without it
     * @return array
     */
    protected function nonFatalCommandStep( $id, $label, array $args, $done, $fallback )
    {
        $self = $this;
        return array(
            'id' => $id, 'label' => $label, 'skip' => '',
            'command' => 'php ' . implode( ' ', $args ),
            'dry' => function () use ( $args ) { return 'php ' . implode( ' ', $args ); },
            'run' => function () use ( $self, $args, $done, $fallback ) {
                list( $code, $output ) = $self->runCommand( array_merge( array( PHP_BINARY ), $args ) );
                if ( $code !== 0 || preg_match( '/(Fatal error|Exception|Parse error)/', implode( "\n", $output ) ) )
                    return array( null, 'not built (exit ' . $code . '); ' . $fallback );
                return array( true, $done );
            },
        );
    }

    /**
     * The warm-up step: after every cache has been cleared, the pages of
     * [DeploySettings] WarmUpURL[] are requested once each, one after the
     * other, by a detached background process, so the first visitor does not
     * pay for compiling the templates and rebuilding the INI, override,
     * translation, design and packed-file caches -- and several first
     * visitors do not all rebuild the same caches at once. The deploy does
     * not wait for it. Anonymous requests only (a login page compiles the
     * admin's page layout, styles and scripts); a URL is requested as given.
     *
     * @return array
     */
    protected function warmUpStep()
    {
        $ini = eZINI::instance( 'velocity.ini' );
        $urls = array();
        if ( $ini->hasVariable( 'DeploySettings', 'WarmUpURL' ) )
            foreach ( (array)$ini->variable( 'DeploySettings', 'WarmUpURL' ) as $url )
                if ( preg_match( '@^https?://[^\s]+$@', trim( (string)$url ) ) )
                    $urls[] = trim( (string)$url );
        $step = array( 'id' => 'warm-up', 'label' => 'warm-up requests', 'skip' => '',
                       'command' => 'curl ' . ( $urls ? count( $urls ) . ' URLs in the background' : '(no [DeploySettings] WarmUpURL[])' ) );
        $curl = '';
        foreach ( array( '/usr/bin/curl', '/bin/curl', '/usr/local/bin/curl' ) as $candidate )
            if ( is_executable( $candidate ) )
            {
                $curl = $candidate;
                break;
            }
        $setsid = is_executable( '/usr/bin/setsid' ) ? '/usr/bin/setsid' : ( is_executable( '/bin/setsid' ) ? '/bin/setsid' : '' );
        if ( !$urls )
            $step['skip'] = 'no [DeploySettings] WarmUpURL[]';
        elseif ( $curl === '' || $setsid === '' )
            $step['skip'] = 'needs curl and setsid';
        $step['dry'] = function () use ( $urls ) { return implode( ' ', $urls ); };
        $self = $this;
        $step['run'] = function () use ( $self, $urls, $curl, $setsid ) {
            // setsid -f: the request process is not this one's child, so the deploy ends at once
            $command = array( $setsid, '-f', $curl, '-s', '-k', '--max-time', '180', '-A', 'Exponential deploy warm-up' );
            foreach ( $urls as $url )
            {
                $command[] = '-o';
                $command[] = '/dev/null';
                $command[] = $url;
            }
            // every descriptor on /dev/null: a pipe would keep this process waiting until curl is done
            $process = @proc_open( $command, array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'file', '/dev/null', 'w' ),
                                                    2 => array( 'file', '/dev/null', 'w' ) ), $pipes, $self->rootDir() );
            $code = is_resource( $process ) ? proc_close( $process ) : 127;
            if ( $code !== 0 )
                return array( false, 'could not start the warm-up (exit ' . $code . ')' );
            return array( true, count( $urls ) . ' URLs requested in the background' );
        };
        return $step;
    }

    /**
     * Run every step, or with dry-run describe them.
     *
     * @return array ok, seconds, steps (each: id, label, command, status
     *         PASS|FAIL|SKIP|DRY|NOT RUN, seconds, message)
     */
    public function run()
    {
        $start = microtime( true );
        $steps = $this->steps();
        $count = count( $steps );
        $report = array();
        $failed = false;

        foreach ( $steps as $i => $step )
        {
            $entry = array( 'id' => $step['id'], 'label' => $step['label'], 'command' => $step['command'],
                            'status' => '', 'seconds' => 0.0, 'message' => '' );
            if ( $failed )
            {
                $entry['status'] = 'NOT RUN';
                $entry['message'] = 'an earlier step failed';
            }
            elseif ( $step['skip'] !== '' )
            {
                $entry['status'] = 'SKIP';
                $entry['message'] = $step['skip'];
            }
            elseif ( !empty( $this->options['dry-run'] ) )
            {
                $entry['status'] = 'DRY';
                $entry['message'] = isset( $step['dry'] ) ? call_user_func( $step['dry'] ) : '';
            }
            else
            {
                $t = microtime( true );
                try
                {
                    list( $ok, $message ) = call_user_func( $step['run'] );
                }
                catch ( Exception $e )
                {
                    list( $ok, $message ) = array( false, get_class( $e ) . ': ' . $e->getMessage() );
                }
                $entry['seconds'] = round( microtime( true ) - $t, 1 );
                $entry['status'] = $ok === null ? 'SKIP' : ( $ok ? 'PASS' : 'FAIL' );
                $entry['message'] = (string)$message;
                $failed = $ok === false;
            }
            $report[] = $entry;
            if ( $this->printer )
                call_user_func( $this->printer, $entry, $i + 1, $count );
        }

        $result = array( 'ok' => !$failed, 'dry-run' => !empty( $this->options['dry-run'] ),
                         'seconds' => round( microtime( true ) - $start, 1 ), 'steps' => $report );

        // the record the next deploy compares against: the start of this one, so a file changed while it ran counts
        // as changed next time
        // --assets-only keeps its own record: it clears none of the caches a full deploy compares against
        if ( !$failed && empty( $this->options['dry-run'] ) && !empty( $this->options['assets-only'] ) )
            $this->markers()->write( 'last-assets', array( 'started' => (int)floor( $start ), 'finished' => time() ) );
        elseif ( !$failed && empty( $this->options['dry-run'] ) )
            $this->markers()->write( 'last', array( 'started' => (int)floor( $start ), 'finished' => time(),
                                                    'changed' => array_keys( $this->changes()['changed'] ) ) );

        // Audit (doc/eng-us/bc/6.0/audit.md, system.velocity.deploy): a deploy that ran (not a dry run)
        if ( empty( $this->options['dry-run'] ) && class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'system.velocity.deploy', function () use ( $report, $failed, $start ) {
                $steps = array();
                foreach ( $report as $entry )
                    $steps[(string)$entry['id']] = (string)$entry['status'];
                return array( 'object' => array( 'type' => 'velocity', 'id' => 'deploy' ), 'verb' => 'deploy',
                              'result' => $failed ? 'failed' : 'success', 'reason' => $failed ? 'error' : null,
                              'after' => array( 'steps' => $steps, 'ms' => (int)round( ( microtime( true ) - $start ) * 1000 ) ) );
            } );
        return $result;
    }

    /**
     * A step that runs one of the installation's PHP scripts.
     *
     * @param string $id
     * @param string $label
     * @param array $args the script and its arguments, relative to the root
     * @param string $skip
     * @param string $writes a PHP file the step writes, checked to parse afterwards
     * @return array
     */
    protected function commandStep( $id, $label, array $args, $skip = '', $writes = '' )
    {
        $root = $this->root;
        $self = $this;
        return array(
            'id' => $id, 'label' => $label, 'skip' => $skip,
            'command' => 'php ' . implode( ' ', $args ),
            'run' => function () use ( $self, $args, $writes, $root ) {
                list( $code, $output ) = $self->runCommand( array_merge( array( PHP_BINARY ), $args ) );
                $tail = trim( implode( ' ', array_slice( $output, -3 ) ) );
                // The autoload generator exits 0 even when it failed, and
                // prints why; an exception's message is its only sign.
                if ( $code !== 0 || preg_match( '/(Fatal error|Exception|Parse error)/', implode( "\n", $output ) ) )
                    return array( false, 'exit ' . $code . ( $tail !== '' ? ': ' . $tail : '' ) );
                if ( $writes !== '' )
                {
                    list( $lint, $lintOut ) = $self->runCommand( array( PHP_BINARY, '-n', '-l', $root . '/' . $writes ) );
                    if ( $lint !== 0 )
                        return array( false, $writes . ' does not parse: ' . trim( implode( ' ', $lintOut ) ) );
                    return array( true, $writes . ' written' );
                }
                return array( true, $tail );
            },
        );
    }

    /**
     * Whether the installation loads overrides (EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE in config.php).
     *
     * @return bool
     */
    public static function overridesEnabled()
    {
        return defined( 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE' ) && EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE;
    }

    /**
     * The doctor of the overrides (./console exp:autoload:overrides check --quick): FAIL only when it exits 1, which
     * it does only for a FAIL finding. Its warnings (a replaced file that changed) are shown, never a failure.
     *
     * @param string $skip
     * @return array
     */
    protected function overridesCheckStep( $skip )
    {
        $self = $this;
        $args = array( 'bin/php/autoloadoverrides.php', 'check', '--quick', '--allow-root-user' );
        return array(
            'id' => 'autoload-overrides-check', 'label' => 'override check', 'skip' => $skip,
            'command' => 'php ' . implode( ' ', $args ),
            'dry' => function () use ( $args ) { return 'php ' . implode( ' ', $args ); },
            'run' => function () use ( $self, $args ) {
                list( $code, $output ) = $self->runCommand( array_merge( array( PHP_BINARY ), $args ) );
                $problems = array_values( preg_grep( '/^(FAIL|WARNING)\s/', $output ) );
                $message = $problems ? implode( ' | ', array_slice( $problems, 0, 3 ) ) : trim( (string)end( $output ) );
                if ( $code === 1 )
                    return array( false, $message );
                if ( $code !== 0 )
                    return array( false, 'exit ' . $code . ': ' . trim( implode( ' ', array_slice( $output, -3 ) ) ) );
                return array( true, $message );
            },
        );
    }

    /**
     * Whether a deploy runs the pending migrations: the option migrate when it is given (--migrate, --no-migrate),
     * else velocity.ini [DeploySettings] Migrate (enabled; anything else, or no setting, is disabled). Pure apart
     * from reading the setting.
     *
     * @param bool|null $option
     * @param eZINI|null $ini velocity.ini
     * @return bool
     */
    public static function migrateEnabled( $option, $ini = null )
    {
        if ( $option !== null )
            return (bool)$option;
        $ini = $ini ?: eZINI::instance( 'velocity.ini' );
        return $ini->hasVariable( 'DeploySettings', 'Migrate' ) && trim( (string)$ini->variable( 'DeploySettings', 'Migrate' ) ) === 'enabled';
    }

    /**
     * The step that runs the pending migrations (exp:migration:migrate --apply, with its captions, record, commit and
     * push as on the command line). Its exit code decides: a migration that fails stops the deploy.
     *
     * @return array
     */
    protected function migrateStep()
    {
        $skip = self::migrateEnabled( $this->options['migrate'] ) ? ''
              : ( $this->options['migrate'] === false ? 'skipped (--no-migrate)' : 'not asked ([DeploySettings] Migrate=disabled; --migrate runs them)' );
        return $this->commandStep( 'migrate', 'pending migrations', array( 'bin/php/expmigrationmigrate.php', '--apply', '--allow-root-user' ), $skip );
    }

    /** The caches the deploy has steps of its own for (cachePlan() decides them; --caches only adds a reason). */
    const PLANNED_CACHES = array( 'ini', 'global_ini', 'tag:ini', 'template', 'template-override', 'translation', 'design_base', 'content', 'exphttpcache',
                                  'template-block', 'ezjscore-packer' );

    /**
     * A step for each cache of --caches the deploy has no step for: --clear-id when it is an id of ezcache,
     * --clear-tag when it is a tag (or written tag:<name>); a name that is neither fails the step.
     *
     * @return array
     */
    protected function extraCacheSteps()
    {
        $steps = array();
        $names = array_diff( self::cacheList( isset( $this->options['caches'] ) ? $this->options['caches'] : array() ), self::PLANNED_CACHES );
        if ( !$names )
            return $steps;
        $cacheList = eZCache::fetchList();
        $ids = eZCache::fetchIDList( $cacheList );
        foreach ( $names as $name )
        {
            $tag = strpos( $name, 'tag:' ) === 0 ? substr( $name, 4 ) : null;
            $arg = $tag !== null ? '--clear-tag=' . $tag : ( in_array( $name, $ids, true ) ? '--clear-id=' : '--clear-tag=' ) . $name;
            $step = $this->commandStep( 'cache-' . str_replace( ':', '-', $name ), $name . ' cache', array( 'bin/php/ezcache.php', $arg, '--allow-root-user' ) );
            $step['dry'] = function () { return 'cleared: --caches'; };
            $steps[] = $step;
        }
        return $steps;
    }

    /**
     * A step that clears one cache by id. One id per call: several in one
     * --clear-id were not all cleared reliably.
     *
     * @param string $id
     * @return array
     */
    protected function cacheStep( $id )
    {
        $step = $this->commandStep( 'cache-' . $id, $id . ' cache',
            array( 'bin/php/ezcache.php', '--clear-id=' . $id, '--allow-root-user' ) );
        return $step;
    }

    /**
     * Top-level directories the kernel autoload generator is told to leave
     * alone: all but kernel/ and lib/, which is where every kernel class is.
     *
     * Without them -k walks the whole installation -- .claude/worktrees held
     * several complete copies of it, and node_modules, extension_src and doc
     * thousands of files more -- only for the result to be the same.
     * Each is anchored at the end too ("name(/|$)"), since the generator
     * matches them as a prefix: "k" alone would also exclude kernel.
     *
     * @return array
     */
    public function kernelExcludes()
    {
        $excludes = array();
        foreach ( (array)@scandir( $this->root ) as $entry )
        {
            if ( $entry === '.' || $entry === '..' || in_array( $entry, array( 'kernel', 'lib' ), true ) )
                continue;
            if ( !is_dir( $this->root . '/' . $entry ) || !preg_match( '/^[\w.\-]+$/', $entry ) )
                continue;
            $excludes[] = preg_quote( $entry, '@' ) . '(/|$)';
        }
        return $excludes;
    }

    /**
     * The PHP-FPM step.
     *
     * @return array
     */
    protected function fpmStep()
    {
        $step = array( 'id' => 'fpm', 'label' => 'reload PHP-FPM', 'command' => 'systemctl reload', 'skip' => '' );
        if ( empty( $this->options['fpm'] ) )
        {
            $step['skip'] = 'skipped (--no-fpm)';
            $step['run'] = null;
            return $step;
        }

        list( $units, $note ) = $this->fpmServices();
        $step['command'] = $units ? 'systemctl reload ' . implode( ' ', $units ) : 'systemctl reload (none found)';

        // A reload is not needed when the FPM's OPcache looks at the files itself: then the
        // step waits until it has, and every pool of the master keeps serving.
        $wait = $units ? $this->fpmRevalidateWait() : null;
        if ( $wait !== null )
        {
            list( $seconds, $why ) = $wait;
            $step['label'] = 'PHP-FPM sees the new code';
            $step['command'] = $seconds > 0 ? 'wait ' . $seconds . ' s (no reload)' : 'nothing to wait for (no reload)';
            $step['dry'] = function () use ( $why ) { return $why; };
            $step['run'] = function () use ( $seconds, $why ) {
                if ( $seconds > 0 )
                    sleep( $seconds );
                return array( true, 'not reloaded: ' . $why . ( $seconds > 0 ? '; waited ' . $seconds . ' s' : '' ) );
            };
            return $step;
        }

        if ( !$units )
            $step['skip'] = $note;
        elseif ( function_exists( 'posix_geteuid' ) && posix_geteuid() !== 0 )
            $step['skip'] = 'not root, so not reloaded: run systemctl reload ' . implode( ' ', $units ) . ' as root';
        elseif ( $this->findSystemctl() === '' )
            $step['skip'] = 'no systemctl on this system: reload ' . implode( ', ', $units ) . ' by hand';

        $self = $this;
        $step['dry'] = function () use ( $note ) { return $note; };
        $step['run'] = function () use ( $self, $units, $note ) {
            $systemctl = $self->findSystemctl();
            foreach ( $units as $unit )
            {
                list( $code, $out ) = $self->runCommand( array( $systemctl, 'reload', $unit ) );
                if ( $code !== 0 )
                    return array( false, 'systemctl reload ' . $unit . ' failed (exit ' . $code . '): ' . trim( implode( ' ', $out ) ) );
                list( , $state ) = $self->runCommand( array( $systemctl, 'is-active', $unit ) );
                if ( trim( implode( '', $state ) ) !== 'active' )
                    return array( false, $unit . ' is ' . trim( implode( '', $state ) ) . ' after the reload' );
            }
            return array( true, 'reloaded ' . implode( ', ', $units ) . ' (' . $note . ')' );
        };
        return $step;
    }

    /**
     * Whether the PHP-FPM step can do without a reload, and how long it then
     * waits instead: [DeploySettings] PhpFpmReload (auto, always, never), or
     * always with the option fpm-reload.
     *
     * A reload costs every site of the master, not only this one. SIGUSR2
     * asks each child of every pool to finish its request, and the master
     * starts no new child until the last has (process_control_timeout, 300 s
     * on Plesk): a request that comes in meanwhile waits for the longest one
     * running anywhere on that PHP version. Measured on the demonstration server (#374): one
     * open 25 s event stream made the next page wait 22.4 s after a reload,
     * and a 135 s request on another pool turned waiting requests into 504s.
     *
     * With auto it is left out when the FPM's OPcache revalidates the files
     * (opcache.validate_timestamps on, revalidate_freq at most 60 s, as read
     * from the FPM binary and the pool files): every changed PHP file, the
     * autoload arrays among them, is then recompiled within revalidate_freq
     * seconds, and the step waits that long (plus one) before the caches of
     * rendered output are cleared. Without OPcache nothing is waited for.
     * What a reload is still needed for: a changed php.ini or pool file, a
     * new PHP extension, PHP files removed or renamed in place (realpath
     * cache) -- deploy --fpm-reload, or PhpFpmReload=always.
     *
     * @return array|null array( seconds to wait, why ), or null: reload
     */
    public function fpmRevalidateWait()
    {
        $ini = eZINI::instance( 'velocity.ini' );
        $mode = $ini->hasVariable( 'DeploySettings', 'PhpFpmReload' )
              ? strtolower( trim( (string)$ini->variable( 'DeploySettings', 'PhpFpmReload' ) ) ) : 'auto';
        if ( !empty( $this->options['fpm-reload'] ) || $mode === 'always' )
            return null;
        if ( $mode === 'never' )
            return array( 0, '[DeploySettings] PhpFpmReload=never' );

        $pools = $this->fpmPoolFiles();
        if ( !$pools )
            return null;
        $longest = 0;
        $notes = array();
        foreach ( $pools as $pool )
        {
            $opcache = $this->fpmOpcacheSettings( $pool );
            if ( $opcache === null )
                return null;    // not known: reload, as before
            if ( !$opcache['enable'] )
            {
                $notes[] = basename( $pool ) . ': no OPcache';
                continue;
            }
            if ( !$opcache['validate_timestamps'] || $opcache['revalidate_freq'] > 60 )
                return null;
            $longest = max( $longest, $opcache['revalidate_freq'] + 1 );
            $notes[] = basename( $pool ) . ': OPcache revalidates every ' . $opcache['revalidate_freq'] . ' s';
        }
        return array( $longest, implode( ', ', $notes ) . ' (a reload holds every pool of the master until its longest request ends; --fpm-reload forces one)' );
    }

    /**
     * The pool files the PHP-FPM step found for this installation (see fpmServices()).
     *
     * @return array
     */
    public function fpmPoolFiles()
    {
        list( $units, $note ) = $this->fpmServices();
        if ( !$units || strpos( $note, 'auto: pool ' ) !== 0 )
            return array();
        return array_values( array_filter( array_map( 'trim', explode( ', ', substr( $note, strlen( 'auto: pool ' ) ) ) ) ) );
    }

    /**
     * The OPcache settings a pool's children run with: the FPM binary's own
     * (php-fpm -i), then the pool file's php_value / php_admin_value lines.
     *
     * @param string $pool pool configuration file
     * @return array|null enable, validate_timestamps (bool), revalidate_freq (int), or null when unknown
     */
    public function fpmOpcacheSettings( $pool )
    {
        $binaries = array(
            '@^(/opt/plesk/php/\d+\.\d+)/etc/php-fpm\.d/@' => '$1/sbin/php-fpm',
            '@^/etc/php-fpm\.d/@'                          => '/usr/sbin/php-fpm',
            '@^/etc/php/(\d+\.\d+)/fpm/pool\.d/@'          => '/usr/sbin/php-fpm$1',
            '@^/etc/opt/remi/(php\d+)/php-fpm\.d/@'        => '/opt/remi/$1/root/usr/sbin/php-fpm',
        );
        $binary = '';
        foreach ( $binaries as $pattern => $path )
            if ( preg_match( $pattern, $pool, $m ) )
            {
                $binary = str_replace( '$1', $m[1] ?? '', $path );
                break;
            }
        if ( $binary === '' || !is_executable( $binary ) )
            return null;
        list( $code, $lines ) = $this->runCommand( array( $binary, '-i' ) );
        if ( $code !== 0 )
            return null;
        $values = array();
        foreach ( $lines as $line )
            if ( preg_match( '/^opcache\.(enable|validate_timestamps|revalidate_freq) => (\S+) => (\S+)/', $line, $m ) )
                $values[$m[1]] = $m[3];
        foreach ( preg_split( '/\r?\n/', (string)@file_get_contents( $pool ) ) as $line )
            if ( preg_match( '/^\s*php_(?:admin_)?(?:value|flag)\[opcache\.(enable|validate_timestamps|revalidate_freq)\]\s*=\s*"?([^"\s;]+)/', $line, $m ) )
                $values[$m[1]] = $m[2];
        if ( !isset( $values['enable'], $values['validate_timestamps'], $values['revalidate_freq'] ) )
            return null;
        $on = function ( $v ) { return in_array( strtolower( $v ), array( '1', 'on', 'true', 'yes' ), true ); };
        return array( 'enable' => $on( $values['enable'] ), 'validate_timestamps' => $on( $values['validate_timestamps'] ),
                      'revalidate_freq' => (int)$values['revalidate_freq'] );
    }

    /**
     * The PHP-FPM services that serve this installation, and how that was
     * decided: [DeploySettings] PhpFpmService, or with "auto" the pool
     * configuration that names this installation.
     *
     * @return array array( array of unit names, note )
     */
    public function fpmServices()
    {
        $ini = eZINI::instance( 'velocity.ini' );
        $setting = $ini->hasVariable( 'DeploySettings', 'PhpFpmService' )
                 ? trim( (string)$ini->variable( 'DeploySettings', 'PhpFpmService' ) ) : 'auto';

        if ( $setting === '' || in_array( strtolower( $setting ), array( 'disabled', 'none', 'false' ), true ) )
            return array( array(), '[DeploySettings] PhpFpmService=disabled: nothing to reload' );

        if ( strtolower( $setting ) !== 'auto' )
        {
            $units = array_values( array_filter( array_map( 'trim', explode( ',', $setting ) ) ) );
            return array( $units, '[DeploySettings] PhpFpmService=' . $setting );
        }

        $root = realpath( $this->root ) ?: $this->root;
        $domain = preg_match( '@^/var/www/vhosts/([^/]+)/@', $root . '/', $m ) ? $m[1] : '';
        $patterns = array(
            '@^/opt/plesk/php/(\d+)\.(\d+)/etc/php-fpm\.d/@' => 'plesk-php$1$2-fpm',
            '@^/etc/php-fpm\.d/@'                            => 'php-fpm',
            '@^/etc/php/(\d+\.\d+)/fpm/pool\.d/@'            => 'php$1-fpm',
            '@^/etc/opt/remi/php(\d+)/php-fpm\.d/@'          => 'php$1-php-fpm',
        );
        $pools = array_merge(
            (array)glob( '/opt/plesk/php/*/etc/php-fpm.d/*.conf' ),
            (array)glob( '/etc/php-fpm.d/*.conf' ),
            (array)glob( '/etc/php/*/fpm/pool.d/*.conf' ),
            (array)glob( '/etc/opt/remi/php*/php-fpm.d/*.conf' ) );

        $units = array();
        $found = array();
        foreach ( $pools as $pool )
        {
            if ( !is_string( $pool ) || !is_readable( $pool ) )
                continue;
            $byName = $domain !== '' && basename( $pool, '.conf' ) === $domain;
            if ( !$byName && !preg_match( '@' . preg_quote( $root, '@' ) . '(/|"|\'|\s|$)@m', (string)@file_get_contents( $pool ) ) )
                continue;
            foreach ( $patterns as $pattern => $unit )
            {
                if ( preg_match( $pattern, $pool, $parts ) )
                {
                    $name = str_replace( array( '$1', '$2' ), array( $parts[1] ?? '', $parts[2] ?? '' ), $unit );
                    $units[$name] = true;
                    $found[] = $pool;
                    break;
                }
            }
        }

        if ( !$units )
            return array( array(), 'no PHP-FPM pool found for this installation'
                . ( $domain !== '' ? ' (none named ' . $domain . '.conf, none naming ' . $root . ')' : ' (none naming ' . $root . ')' )
                . ': set [DeploySettings] PhpFpmService to the service, or to disabled' );

        return array( array_keys( $units ), 'auto: pool ' . implode( ', ', $found ) );
    }

    /**
     * @return string the systemctl binary, or ''
     */
    public function findSystemctl()
    {
        foreach ( array( '/usr/bin/systemctl', '/bin/systemctl', '/usr/sbin/systemctl' ) as $candidate )
            if ( is_executable( $candidate ) )
                return $candidate;
        return '';
    }

    /**
     * The engine archive step: brought up to date before any service is
     * touched, so a kernel file that does not parse stops the deploy while
     * PHP-FPM and Velocity still run the old code. The restart after it then
     * finds the archive current. Only when the Velocity restart will read one.
     *
     * @return array
     */
    protected function archiveStep()
    {
        $archive = $this->velocity->enginePhar();
        $step = array( 'id' => 'engine-archive', 'label' => 'engine archive',
                       'command' => 'php bin/php/phar.php build' . ( !empty( $this->options['rebuild-phar'] ) ? ' --force' : '' ),
                       'skip' => '' );
        if ( empty( $this->options['velocity'] ) )
            $step['skip'] = 'not needed (--no-velocity)';
        elseif ( $archive === '' || !class_exists( 'expPhar' ) )
            $step['skip'] = 'not used: Velocity reads the engine from the files on disk (EnginePhar=disabled)';
        elseif ( !is_file( $archive ) )
            $step['skip'] = 'no archive at ' . $archive . ' (exp:phar build builds the first one)';

        $options = $this->options;
        $step['dry'] = function () use ( $archive, $options ) {
            if ( !empty( $options['rebuild-phar'] ) )
                return 'would be rebuilt (--rebuild-phar)';
            $check = expPhar::check( $archive, false );
            return $check['current'] ? 'current, would not be rebuilt' : 'would be rebuilt: ' . $check['reason'];
        };

        $self = $this;
        $velocity = $this->velocity;
        $step['run'] = function () use ( $self, $velocity, $archive, $options ) {
            if ( !$velocity->isRunning() )
                return array( null, 'not needed: Velocity is not running' );
            $args = array( PHP_BINARY, '-d', 'phar.readonly=0', 'bin/php/phar.php', 'build', '--json',
                           '--allow-root-user', '--output=' . $archive );
            if ( !empty( $options['rebuild-phar'] ) )
                $args[] = '--force';
            list( $code, $output ) = $self->runCommand( $args );
            $result = null;
            foreach ( array_reverse( $output ) as $line )
                if ( $line !== '' && $line[0] === '{' && is_array( $result = json_decode( $line, true ) ) )
                    break;
            if ( !is_array( $result ) )
                return array( false, 'exit ' . $code . ': ' . trim( implode( ' ', array_slice( $output, -3 ) ) ) );
            if ( empty( $result['ok'] ) )
            {
                $bad = !empty( $result['data']['unparsable'] ) ? ': ' . implode( ', ', $result['data']['unparsable'] ) : '';
                return array( false, $result['message'] . $bad . ' -- nothing was reloaded or restarted' );
            }
            return array( true, empty( $result['data']['rebuilt'] ) ? 'engine.phar is current, not rebuilt'
                                : 'engine.phar rebuilt: ' . ( $result['data']['reason'] ?? '' ) );
        };
        return $step;
    }

    /**
     * The Velocity restart step.
     *
     * @return array
     */
    protected function velocityStep()
    {
        $step = array( 'id' => 'velocity', 'label' => 'restart Velocity',
                       'command' => 'php bin/php/velocity.php restart', 'skip' => '' );
        $args = array( PHP_BINARY, 'bin/php/velocity.php', 'restart', '--json', '--allow-root-user' );
        if ( $this->options['engine'] !== '' )
        {
            $args[] = '--engine=' . $this->options['engine'];
            $step['command'] .= ' --engine=' . $this->options['engine'];
        }
        // --rebuild-phar is the archive step's; the restart finds the result current.

        if ( empty( $this->options['velocity'] ) )
            $step['skip'] = 'skipped (--no-velocity)';

        $velocity = $this->velocity;
        $step['dry'] = function () use ( $velocity ) {
            if ( $velocity->isRunning() )
                return 'running: would be restarted';
            return expVelocityMarkers::forVelocity( $velocity )->isStopped()
                ? 'stopped with exp:velocity stop: would be left stopped'
                : 'not running, and not stopped on purpose: would be started';
        };

        $self = $this;
        $step['run'] = function () use ( $self, $velocity, $args ) {
            // Not started when it was stopped on purpose (exp:velocity stop): a
            // deploy brings the running services up to date, it does not decide
            // which ones should run. A server that is down without that -- a
            // restart whose caller was killed half-way -- is started.
            if ( !$velocity->isRunning() && expVelocityMarkers::forVelocity( $velocity )->isStopped() )
                return array( null, 'stopped with exp:velocity stop, so not restarted (exp:velocity start starts it)' );

            list( $code, $output ) = $self->runCommand( $args );
            $result = null;
            foreach ( array_reverse( $output ) as $line )
                if ( ( $line = trim( $line ) ) !== '' && $line[0] === '{' && is_array( $result = json_decode( $line, true ) ) )
                    break;
            if ( !is_array( $result ) )
                return array( false, 'exit ' . $code . ': ' . trim( implode( ' ', array_slice( $output, -3 ) ) ) );
            $message = isset( $result['message'] ) ? (string)$result['message'] : '';
            $root = rtrim( eZSys::rootDir(), '/' );
            if ( $root !== '' )
                $message = str_replace( $root . '/', '', $message );
            return array( $code === 0 && !empty( $result['ok'] ), $message );
        };
        return $step;
    }

    /**
     * The step that restarts the other Velocity servers serving this installation.
     *
     * A node can serve the installation from Velocity servers other than the one bin/php/velocity.php restarts: a
     * server per site of the Debian-style layout (sites-enabled/<site>.conf under /etc/vc or /etc/qbix), each run by
     * its own systemd service, as a hosting panel or a packaged install sets them up. Each one loads the
     * installation's classes when it starts, so after a PHP change it keeps running the old code until it is
     * restarted: a kernel class added by the change is not found, and the pages that use it answer 500. The servers
     * are found by what they serve (sitePlan()), never by their names: a running server whose enabled site file has
     * a host with this installation as its document root, or whose --root is this installation. Each systemd service
     * running one is restarted once (a stop drains the connections first) and the step waits until it answers again.
     * Only running servers are restarted: a service that is stopped (or stopped itself while idle) is left stopped.
     * A host with a site restart hook (siteRestartHook(): /etc/vc/hooks/site-restart or /etc/qbix/hooks/site-restart)
     * has each one restarted by the hook instead, and the hook's exit code decides.
     *
     * @return array
     */
    protected function sitesStep()
    {
        $hook = self::siteRestartHook();
        $step = array( 'id' => 'sites', 'label' => 'restart Velocity sites',
                       'command' => $hook !== '' ? $hook . ' <site> <service> <host>...' : 'systemctl restart <service>',
                       'skip' => '' );
        if ( empty( $this->options['velocity'] ) )
            $step['skip'] = 'skipped (--no-velocity)';
        elseif ( PHP_OS_FAMILY === 'Windows' || !is_dir( '/proc' ) )
            $step['skip'] = 'no Velocity site servers to find on this system';

        $self = $this;
        $root = $this->root;
        $own = $this->velocity->pidFile();
        $describe = function ( array $services ) {
            $names = array();
            foreach ( $services as $service => $entry )
                $names[] = $service . ' (' . implode( ', ', $entry['sites'] ) . ')';
            return implode( '; ', $names );
        };
        $step['dry'] = function () use ( $root, $own, $describe ) {
            list( $plan, $note ) = self::velocitySites( $root, $own );
            if ( !$plan['services'] )
                return $note;
            $hook = self::siteRestartHook();
            return ( $hook !== ''
                       ? 'would run the site restart hook ' . $hook . ' for '
                       : 'would restart (systemctl restart) ' )
                   . $describe( $plan['services'] ) . ( $note !== '' ? '; ' . $note : '' );
        };
        $step['run'] = function () use ( $self, $root, $own, $describe ) {
            list( $plan, $note ) = self::velocitySites( $root, $own );
            if ( !$plan['services'] )
                return array( null, $note );
            if ( function_exists( 'posix_geteuid' ) && posix_geteuid() !== 0 )
                return array( null, 'not root, so not restarted: run systemctl restart for ' . $describe( $plan['services'] ) . ' as root' );
            $hook = self::siteRestartHook();
            $systemctl = '';
            foreach ( array( '/usr/bin/systemctl', '/bin/systemctl' ) as $candidate )
                if ( is_file( $candidate ) && is_executable( $candidate ) )
                    $systemctl = $candidate;
            if ( $hook === '' && $systemctl === '' )
                return array( null, 'no systemctl, so not restarted: restart ' . $describe( $plan['services'] ) );
            list( $ok, $message ) = self::restartSiteServices( $plan['services'], $hook, $systemctl,
                function ( array $command ) use ( $self ) { return $self->runCommand( $command ); },
                function ( $host, $port ) { return expVelocityDeploy::waitForAnswer( $host, $port, expVelocityDeploy::SITE_ANSWER_TIMEOUT ); } );
            return array( $ok, $message . ( $ok && $note !== '' ? '; ' . $note : '' ) );
        };
        return $step;
    }

    /** Seconds a restarted site server has to answer again (its warm-up loads the installation) */
    const SITE_ANSWER_TIMEOUT = 180;

    /**
     * Where a host keeps its site restart hook, in the order they are looked at: the distribution's tree (/etc/vc)
     * first, then the engine's base tree (/etc/qbix), as for siteDirs().
     *
     * @return array
     */
    public static function siteRestartHookPaths()
    {
        return array( '/etc/vc/hooks/site-restart', '/etc/qbix/hooks/site-restart' );
    }

    /**
     * The site restart hook of this host: the first executable file of $paths (siteRestartHookPaths() when null),
     * '' when there is none.
     *
     * A host that manages its site servers with its own tool (a hosting panel's, which may check a load balancer,
     * leave idle servers stopped, warm the pages and purge front caches after a restart) installs a hook, and the
     * deploy restarts each site server through it instead of with systemctl restart. It is called once per service
     * as  <hook> <site> <service> [<host> ...]:  the enabled site's name (its file's name without .conf), the systemd
     * service that runs it, and the hosts of that site file whose document root serves this installation, the
     * site's own hosts before its aliases. Exit 0 means restarted (or deliberately left as it is); anything else
     * fails the step with the hook's last lines of output.
     *
     * @param array|null $paths
     * @return string
     */
    public static function siteRestartHook( $paths = null )
    {
        foreach ( $paths === null ? self::siteRestartHookPaths() : $paths as $path )
            if ( is_file( $path ) && is_executable( $path ) )
                return $path;
        return '';
    }

    /**
     * Restart the site servers of sitePlan(): through $hook when there is one (its exit code decides), else with
     * systemctl restart, each then waited for until it answers. Stops at the first failure.
     *
     * @param array $services sitePlan() services
     * @param string $hook siteRestartHook(), '' for none
     * @param string $systemctl
     * @param callable $run function( array $command ): array( exit code, output lines )
     * @param callable $answers function( $host, $port ): bool, whether a restarted server answers again
     * @return array array( bool, message )
     */
    public static function restartSiteServices( array $services, $hook, $systemctl, $run, $answers )
    {
        $done = array();
        $before = function () use ( &$done ) { return $done ? '; restarted before it: ' . implode( '; ', $done ) : ''; };
        foreach ( $services as $service => $entry )
        {
            $started = microtime( true );
            if ( $hook !== '' )
            {
                $site = isset( $entry['sites'][0] ) ? (string)$entry['sites'][0] : '';
                $hosts = isset( $entry['hosts'] ) ? (array)$entry['hosts'] : array();
                list( $code, $output ) = call_user_func( $run, array_merge( array( $hook, $site, $service ), $hosts ) );
                $said = trim( implode( ' ', array_slice( array_filter( array_map( 'trim', (array)$output ), 'strlen' ), -3 ) ) );
                if ( $code !== 0 )
                    return array( false, basename( $hook ) . ' ' . $site . ' failed (exit ' . $code . ')'
                                         . ( $said !== '' ? ': ' . $said : '' ) . $before() );
                $done[] = sprintf( '%s via %s (%.1fs)%s', $service, $hook, microtime( true ) - $started,
                                   $said !== '' ? ': ' . $said : '' );
                continue;
            }
            list( $code, $output ) = call_user_func( $run, array( $systemctl, 'restart', $service ) );
            if ( $code !== 0 )
                return array( false, 'systemctl restart ' . $service . ' failed (exit ' . $code . '): '
                                     . trim( implode( ' ', array_slice( (array)$output, -3 ) ) ) . $before() );
            if ( !call_user_func( $answers, $entry['host'], $entry['port'] ) )
                return array( false, $service . ' restarted but does not answer on ' . $entry['host'] . ':' . $entry['port']
                                     . ' after ' . self::SITE_ANSWER_TIMEOUT . 's' . $before() );
            $done[] = sprintf( '%s restarted (answers, %.1fs)', $service, microtime( true ) - $started );
        }
        return array( true, implode( '; ', $done ) );
    }

    /**
     * The site directories of the Debian-style layout: sites-enabled of /etc/vc (the distribution's) and of
     * /etc/qbix (the engine's base tree).
     *
     * @return array
     */
    public static function siteDirs()
    {
        return array( '/etc/vc/sites-enabled', '/etc/qbix/sites-enabled' );
    }

    /**
     * The Velocity servers to restart for this installation, read from the enabled site files and the running
     * processes: array( array( services => sitePlan(), manual => ... ), note ).
     *
     * @param string $root the installation root
     * @param string $ownPidFile the pid file of the installation's own server (restarted by the step before)
     * @param array|null $dirs sites-enabled directories, siteDirs() when null
     * @param string $proc the proc file system
     * @return array
     */
    public static function velocitySites( $root, $ownPidFile, $dirs = null, $proc = '/proc' )
    {
        $files = self::siteFiles( $dirs === null ? self::siteDirs() : $dirs );
        $plan = self::sitePlan( $files, self::runningServers( $proc ), $root, $ownPidFile );
        $notes = array();
        foreach ( $plan['manual'] as $server )
            $notes[] = 'pid ' . $server['pid'] . ' (' . $server['site'] . ') serves this installation but is not run by a systemd service: restart it by hand';
        if ( !$plan['services'] && !$plan['manual'] )
            $notes[] = 'no other Velocity server serves this installation (' . count( $files ) . ' enabled sites)';
        return array( $plan, implode( '; ', $notes ) );
    }

    /**
     * The enabled site files of sites-enabled directories: real path => host => document root (hostRoots()).
     *
     * @param array $dirs
     * @return array
     */
    public static function siteFiles( array $dirs )
    {
        $files = array();
        foreach ( $dirs as $dir )
        {
            foreach ( (array)glob( rtrim( $dir, '/' ) . '/*.conf' ) as $file )
            {
                if ( !is_string( $file ) || !is_readable( $file ) )
                    continue;
                $real = realpath( $file );
                $files[$real !== false ? $real : $file] = self::hostRoots( (string)file_get_contents( $file ) );
            }
        }
        ksort( $files );
        return $files;
    }

    /**
     * Host => document root of a Velocity site file ({"Q": {"webserver": {"hosts": {...}}}}); a host whose value
     * names another host (an alias) gets that host's root.
     *
     * @param string $json the file's contents
     * @return array
     */
    public static function hostRoots( $json )
    {
        $data = json_decode( (string)$json, true );
        $hosts = is_array( $data ) && isset( $data['Q']['webserver']['hosts'] ) && is_array( $data['Q']['webserver']['hosts'] )
               ? $data['Q']['webserver']['hosts'] : array();
        $roots = array();
        foreach ( $hosts as $host => $value )
            if ( is_array( $value ) && isset( $value['root'] ) && is_string( $value['root'] ) )
                $roots[(string)$host] = $value['root'];
        foreach ( $hosts as $host => $value )
            if ( is_string( $value ) && isset( $roots[$value] ) )
                $roots[(string)$host] = $roots[$value];
        return $roots;
    }

    /**
     * Whether a document root serves the installation at $root: it is that directory, or its index.php is the
     * installation's (a document root of links into the installation, as a second host of the same installation
     * has it).
     *
     * @param string $docroot
     * @param string $root
     * @return bool
     */
    public static function servesRoot( $docroot, $root )
    {
        $real = realpath( $root );
        if ( $docroot === '' || $real === false )
            return false;
        $doc = realpath( $docroot );
        if ( $doc === false )
            return false;
        if ( $doc === $real )
            return true;
        $index = realpath( $doc . '/index.php' );
        return $index !== false && $index === realpath( $real . '/index.php' );
    }

    /**
     * The running Velocity servers, read from the proc file system: the processes of qbixserver (.php, .phar or the
     * binary) whose parent is not one too (workers are left out), each with its pid, --config, --root, --pid,
     * --host, --port and the systemd service that runs it ('' when none: a scope, a shell).
     *
     * @param string $proc
     * @return array
     */
    public static function runningServers( $proc = '/proc' )
    {
        $found = array();
        foreach ( (array)glob( rtrim( $proc, '/' ) . '/[1-9]*', GLOB_ONLYDIR ) as $dir )
        {
            $cmdline = @file_get_contents( $dir . '/cmdline' );
            if ( !is_string( $cmdline ) || $cmdline === '' )
                continue;
            $args = explode( "\0", rtrim( $cmdline, "\0" ) );
            $at = null;
            foreach ( $args as $i => $arg )
                if ( preg_match( '/^qbixserver(\.php|\.phar)?$/', basename( $arg ) ) )
                {
                    $at = $i;
                    break;
                }
            if ( $at === null )
                continue;
            $opts = array( 'config' => '', 'root' => '', 'pid' => '', 'host' => '127.0.0.1', 'port' => 0 );
            $rest = array_slice( $args, $at + 1 );
            foreach ( $rest as $i => $arg )
            {
                if ( !preg_match( '/^--(config|root|pid|host|port)(?:=(.*))?$/s', $arg, $m ) )
                    continue;
                $value = isset( $m[2] ) ? $m[2] : ( isset( $rest[$i + 1] ) ? $rest[$i + 1] : '' );
                $opts[$m[1]] = $m[1] === 'port' ? (int)$value : $value;
            }
            $stat = (string)@file_get_contents( $dir . '/stat' );
            $ppid = preg_match( '/^\d+\s+\(.*\)\s+\S\s+(\d+)/s', $stat, $m ) ? (int)$m[1] : 0;
            $service = '';
            foreach ( preg_split( '/\r?\n/', (string)@file_get_contents( $dir . '/cgroup' ) ) as $line )
                if ( preg_match( '#/([^/]+\.service)$#', trim( $line ), $m ) )
                    $service = $m[1];
            $found[(int)basename( $dir )] = $opts + array( 'pid' => '', 'ppid' => $ppid, 'service' => $service );
        }
        $servers = array();
        foreach ( $found as $pid => $server )
            if ( !isset( $found[$server['ppid']] ) )
                $servers[] = array( 'process' => $pid ) + $server;
        return $servers;
    }

    /**
     * The servers to restart: those serving $root, by an enabled site file with a host whose document root serves
     * it (servesRoot()) or by their --root, other than the installation's own server ($ownPidFile, and the pid
     * files of its further instances). services: service => array( sites, pids, host, port ), each service once;
     * manual: the servers no systemd service runs.
     *
     * @param array $files from siteFiles()
     * @param array $servers from runningServers()
     * @param string $root the installation root
     * @param string $ownPidFile
     * @return array
     */
    public static function sitePlan( array $files, array $servers, $root, $ownPidFile )
    {
        $own = '';
        if ( $ownPidFile !== '' )
            $own = '#^' . preg_quote( preg_replace( '/\.pid$/', '', $ownPidFile ), '#' ) . '(\.\d+)?\.pid$#';
        $plan = array( 'services' => array(), 'manual' => array() );
        foreach ( $servers as $server )
        {
            if ( $own !== '' && $server['pid'] !== '' && preg_match( $own, $server['pid'] ) )
                continue;
            $config = $server['config'] !== '' ? realpath( $server['config'] ) : false;
            $serves = $server['root'] !== '' && self::servesRoot( $server['root'], $root );
            if ( !$serves && $config !== false && isset( $files[$config] ) )
                foreach ( $files[$config] as $docroot )
                    if ( self::servesRoot( $docroot, $root ) )
                    {
                        $serves = true;
                        break;
                    }
            if ( !$serves )
                continue;
            $site = $server['config'] !== '' ? basename( $server['config'], '.conf' ) : basename( $server['root'] );
            if ( $server['service'] === '' )
            {
                $plan['manual'][] = array( 'pid' => $server['process'], 'site' => $site );
                continue;
            }
            $entry =& $plan['services'][$server['service']];
            if ( $entry === null )
                $entry = array( 'sites' => array(), 'pids' => array(), 'host' => $server['host'], 'port' => $server['port'],
                                'hosts' => array() );
            if ( !in_array( $site, $entry['sites'], true ) )
                $entry['sites'][] = $site;
            if ( $config !== false && isset( $files[$config] ) )
                foreach ( $files[$config] as $host => $docroot )
                    if ( !in_array( (string)$host, $entry['hosts'], true ) && self::servesRoot( $docroot, $root ) )
                        $entry['hosts'][] = (string)$host;
            $entry['pids'][] = $server['process'];
            unset( $entry );
        }
        ksort( $plan['services'] );
        return $plan;
    }

    /**
     * Wait until host:port accepts a connection, at most $timeout seconds. A server with no port known (0) is not
     * waited for.
     *
     * @param string $host
     * @param int $port
     * @param int $timeout
     * @return bool
     */
    public static function waitForAnswer( $host, $port, $timeout )
    {
        if ( (int)$port <= 0 )
            return true;
        $host = in_array( $host, array( '', '0.0.0.0', '::', '[::]' ), true ) ? '127.0.0.1' : $host;
        $deadline = microtime( true ) + $timeout;
        do
        {
            $socket = @fsockopen( $host, (int)$port, $errno, $errstr, 1.0 );
            if ( is_resource( $socket ) )
            {
                fclose( $socket );
                return true;
            }
            usleep( 500000 );
        }
        while ( microtime( true ) < $deadline );
        return false;
    }

    /** @return string the installation root, for the step closures */
    public function rootDir()
    {
        return $this->root;
    }

    /**
     * Run a command in the installation root, without a shell.
     *
     * Public for the step closures, which PHP binds to no object here.
     *
     * @param array $command the program and its arguments
     * @return array array( exit code, output lines, stdout and stderr together )
     */
    public function runCommand( array $command )
    {
        $process = @proc_open( $command, array( 0 => array( 'file', '/dev/null', 'r' ),
                                                1 => array( 'pipe', 'w' ),
                                                2 => array( 'redirect', 1 ) ),
                               $pipes, $this->root );
        if ( !is_resource( $process ) )
            return array( 127, array( 'could not run ' . $command[0] ) );
        $output = stream_get_contents( $pipes[1] );
        fclose( $pipes[1] );
        $code = proc_close( $process );
        // Without colours, and without what every script says when run as
        // root, so the last lines are the ones worth showing.
        $output = preg_replace( '/\e\[[0-9;]*m/', '', (string)$output );
        $lines = array();
        foreach ( preg_split( '/\r?\n/', rtrim( $output ) ) as $line )
        {
            if ( trim( $line ) === '' || strpos( $line, 'With great power comes great responsibility' ) !== false
                 || strpos( $line, 'seconds to break the script' ) !== false )
                continue;
            $lines[] = rtrim( $line );
        }
        return array( $code, $lines );
    }
}

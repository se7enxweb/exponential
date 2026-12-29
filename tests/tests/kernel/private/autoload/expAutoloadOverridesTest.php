<?php
/**
 * The overrides of the autoload scan (bin/php/ezpgenerateautoloads.php -o) and the override loader of autoload.php:
 * kernel, Composer (class map, PSR-4, PSR-0) and extension-over-extension overrides found in the active extensions
 * only, never in an extension's own vendor/; the first registered copy wins (the active extensions, then each
 * siteaccess's ActiveAccessExtensions, then by path) and the others are skipped with a notice; the state file with
 * the checksums of the replaced files (a change is a warning only); the doctor (expAutoloadOverridesDoctor); the
 * runtime order of the loaders, checked in a separate PHP process on a copy of autoload.php.
 *
 * No database. Each test builds a small installation (kernel array, extensions, a vendor/ with Composer's generated
 * maps) under var/tmp and removes it in tearDown(); nothing outside it is written.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

/** A generator whose settings and Composer reads are the test's */
class expAutoloadOverridesTestGenerator extends eZAutoloadGenerator
{
    /** @var array the global active extensions, in order */
    public $active = array();

    /** @var array the ActiveAccessExtensions of the siteaccesses, in AvailableSiteAccessList order */
    public $siteAccess = array();

    /** @var array the Composer files read, by name */
    public $reads = array();

    protected function activeExtensionNames()
    {
        return $this->active;
    }

    protected function siteAccessExtensionNames()
    {
        return $this->siteAccess;
    }

    protected function getExtensionRoots()
    {
        return array( 'extension' );
    }

    protected function readComposerFile( $path )
    {
        $this->reads[] = basename( $path );
        return parent::readComposerFile( $path );
    }
}

/** A deploy whose commands are answered by the test */
class expAutoloadOverridesTestDeploy extends expVelocityDeploy
{
    /** @var array array( exit code, output lines ) */
    public $answer = array( 0, array() );

    public function runCommand( array $command )
    {
        return $this->answer;
    }

    public function checkStep()
    {
        return $this->overridesCheckStep( '' );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expAutoloadOverridesTest extends PHPUnit\Framework\TestCase
{
    /** @var string the scratch directory */
    private $dir;

    /** @var string the installation made for the test (real path) */
    private $root;

    /** @var string */
    private $cwd;

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        $base = dirname( __DIR__, 5 );
        $this->dir = $base . '/var/tmp/phpunit-autoload-overrides-' . getmypid() . '-' . mt_rand();
        mkdir( "$this->dir/site", 0755, true );
        $this->root = realpath( "$this->dir/site" );

        $this->file( 'autoload/ezp_kernel.php', "<?php\nreturn array(\n    'eZFixtureKernel' => 'kernel/classes/ezfixturekernel.php',\n);\n" );
        $this->file( 'kernel/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'kernel'; }\n" );
        $this->file( 'vendor/autoload.php', "<?php\n" );
        $this->file( 'vendor/acme/lib/src/Mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'vendor'; }\n" );
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php' ), array( 'Acme\\' => array( 'vendor/acme/lib/src' ) ) );
    }

    protected function tearDown(): void
    {
        chdir( $this->cwd );
        if ( is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
    }

    // ---------------------------------------------------------------- fixture helpers

    private function file( $path, $code )
    {
        $full = "$this->root/$path";
        if ( !is_dir( dirname( $full ) ) )
            mkdir( dirname( $full ), 0755, true );
        file_put_contents( $full, $code );
    }

    /**
     * Composer's generated maps, paths given relative to the installation.
     */
    private function composer( array $classMap, array $psr4 = array(), array $psr0 = array(), $authoritative = false, $version = '1.2.3' )
    {
        $absolute = function ( $path ) { return $this->root . '/' . $path; };
        $export = function ( array $map, $many ) use ( $absolute ) {
            $out = array();
            foreach ( $map as $key => $value )
                $out[$key] = $many ? array_map( $absolute, (array)$value ) : $absolute( $value );
            return "<?php\nreturn " . var_export( $out, true ) . ";\n";
        };
        $this->file( 'vendor/composer/autoload_classmap.php', $export( $classMap, false ) );
        $this->file( 'vendor/composer/autoload_psr4.php', $export( $psr4, true ) );
        $this->file( 'vendor/composer/autoload_namespaces.php', $export( $psr0, true ) );
        $this->file( 'vendor/composer/autoload_real.php', "<?php\n// generated\n" . ( $authoritative ? "\$loader->setClassMapAuthoritative(true);\n" : '' ) );
        $this->file( 'vendor/composer/installed.json', json_encode( array( 'packages' => array(
            array( 'name' => 'acme/lib', 'version' => $version, 'install-path' => '../acme/lib' ),
            array( 'name' => 'acme/deep', 'version' => '2.0.0', 'install-path' => '../acme/deep' ),
        ) ) ) );
    }

    /**
     * Runs the scan of the test installation.
     *
     * @param array $active the global active extensions
     * @param array $siteAccess the ActiveAccessExtensions of the siteaccesses
     * @param string $mode 'o' (overrides) or 'e' (extension array)
     * @return expAutoloadOverridesTestGenerator
     */
    private function scan( array $active, array $siteAccess = array(), $mode = 'o' )
    {
        chdir( $this->root );
        try
        {
            $generator = new expAutoloadOverridesTestGenerator( new ezpAutoloadGeneratorOptions( array(
                'basePath' => $this->root, 'writeFiles' => true,
                'searchKernelOverride' => $mode === 'o', 'searchExtensionFiles' => $mode === 'e' ) ) );
            $generator->active = $active;
            $generator->siteAccess = $siteAccess;
            $generator->buildAutoloadArrays();
        }
        finally
        {
            chdir( $this->cwd );
        }
        return $generator;
    }

    private function overrideMap()
    {
        return include "$this->root/var/autoload/ezp_override.php";
    }

    private function extensionMap()
    {
        return include "$this->root/var/autoload/ezp_extension.php";
    }

    private function stateFile()
    {
        return include "$this->root/var/autoload/ezp_override_state.php";
    }

    private function doctor( array $options = array() )
    {
        chdir( $this->root );
        $generator = new expAutoloadOverridesTestGenerator( new ezpAutoloadGeneratorOptions(
            array( 'basePath' => $this->root, 'writeFiles' => false, 'searchKernelOverride' => true ) ) );
        chdir( $this->cwd );
        return new expAutoloadOverridesDoctor( $this->root, $generator, $options + array(
            'scanInactive' => false, 'overridesOn' => true, 'archiveFiles' => null, 'preloaded' => array(),
            'loaders' => array( array( 'expOverrideAutoloader', 'load' ) ) ) );
    }

    private static function levels( array $findings, $level, $check = null )
    {
        return array_values( array_filter( $findings, function ( $finding ) use ( $level, $check ) {
            return $finding[0] === $level && ( $check === null || $finding[1] === $check );
        } ) );
    }

    /**
     * Runs a copy of autoload.php in a PHP process of its own, then loads $classes.
     *
     * @param string|null $constant 'true', 'false' or null (not defined) for EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE
     * @param bool $platform Composer loaded before autoload.php (a Platform project's front controller)
     * @return array loaders (in queue order) and files (class => file it was loaded from)
     */
    private function runtime( array $classes, $constant = 'true', $platform = false )
    {
        $source = dirname( __DIR__, 5 );
        copy( "$source/autoload.php", "$this->root/autoload.php" );
        $this->file( 'lib/phpcompat.php', (string)file_get_contents( "$source/lib/phpcompat.php" ) );
        $this->file( 'config.php', "<?php\n" . ( $constant !== null ? "define( 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE', $constant );\n" : '' ) );
        $loader = <<<'PHP'
namespace Composer\Autoload
{
    if ( !class_exists( 'Composer\Autoload\ClassLoader', false ) )
    {
        class ClassLoader
        {
            public $map = array();
            public function loadClass( $class )
            {
                if ( isset( $this->map[$class] ) )
                {
                    require $this->map[$class];
                    return true;
                }
                return null;
            }
        }
    }
}
PHP;
        // stands in for Composer: registers itself in front (register(true)), then runs its "files", one of which is
        // the installation's autoload.php
        $this->file( 'vendor/autoload.php', "<?php\n$loader\nnamespace\n{\n    \$loader = new \\Composer\\Autoload\\ClassLoader();\n"
                     . "    \$loader->map = require __DIR__ . '/composer/autoload_classmap.php';\n"
                     . "    spl_autoload_register( array( \$loader, 'loadClass' ), true, true );\n"
                     . "    require __DIR__ . '/../autoload.php';\n}\n" );
        $this->file( 'platform.php', "<?php\n$loader\nnamespace\n{\n    \$loader = new \\Composer\\Autoload\\ClassLoader();\n"
                     . "    \$loader->map = require __DIR__ . '/vendor/composer/autoload_classmap.php';\n"
                     . "    spl_autoload_register( array( \$loader, 'loadClass' ), true, true );\n}\n" );
        $this->file( 'runner.php', <<<'PHP'
<?php
if ( $argv[1] === 'platform' )
    require __DIR__ . '/platform.php';
require __DIR__ . '/autoload.php';
$out = array( 'loaders' => array(), 'files' => array() );
foreach ( spl_autoload_functions() as $f )
    $out['loaders'][] = is_array( $f ) ? ( is_object( $f[0] ) ? get_class( $f[0] ) : $f[0] ) . '::' . $f[1] : ( is_string( $f ) ? $f : 'closure' );
foreach ( array_slice( $argv, 2 ) as $class )
    $out['files'][$class] = class_exists( $class ) ? substr( ( new ReflectionClass( $class ) )->getFileName(), strlen( __DIR__ ) + 1 ) : null;
echo json_encode( $out );
PHP
        );
        $command = array_merge( array( PHP_BINARY, "$this->root/runner.php", $platform ? 'platform' : 'composer' ), $classes );
        $process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, $this->root,
                              expTestChildEnvironment::with( array( 'PATH' => (string)getenv( 'PATH' ) ) ) );
        $output = stream_get_contents( $pipes[1] );
        $errors = stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        proc_close( $process );
        $result = json_decode( (string)$output, true );
        $this->assertIsArray( $result, "the runner printed: $output $errors" );
        return $result;
    }

    // ---------------------------------------------------------------- 1-3: active extensions only

    /** 1 */
    public function testAKernelOverrideInAnActiveExtensionIsWrittenAsBefore()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'a'; }\n" );
        $generator = $this->scan( array( 'a' ) );
        $this->assertSame( array( 'eZFixtureKernel' => 'extension/a/classes/ezfixturekernel.php' ), $this->overrideMap() );
        $this->assertStringContainsString( "Class eZFixtureKernel in file extension/a/classes/ezfixturekernel.php will override:\nkernel/classes/ezfixturekernel.php",
                                           implode( "\n", $generator->getMessages() ) );
        $state = $this->stateFile();
        $this->assertSame( 'kernel', $state['overrides']['eZFixtureKernel']['kind'] );
        $this->assertSame( sha1_file( "$this->root/kernel/classes/ezfixturekernel.php" ), $state['overrides']['eZFixtureKernel']['replaced_sha1'] );
        $this->assertSame( 'se7enxweb/exponential', $state['overrides']['eZFixtureKernel']['package'] );
    }

    /** 2 */
    public function testAKernelOverrideInAnInactiveExtensionIsNotWritten()
    {
        $this->file( 'extension/a/classes/other.php', "<?php\nclass FixtureOther {}\n" );
        $this->file( 'extension/old/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'old'; }\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array(), $this->overrideMap() );
        $this->assertSame( array(), $this->stateFile()['overrides'] );
    }

    /** 3 */
    public function testWithoutReadableActiveExtensionsNothingIsWrittenAndItSaysSo()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $generator = $this->scan( array(), array( 'a' ) );
        $this->assertSame( array(), $this->overrideMap() );
        $this->assertStringContainsString( 'The active extensions could not be read', implode( "\n", $generator->getWarnings() ) );
        $this->assertSame( array(), $generator->extensionOrder(), 'no siteaccess list without the global one' );
    }

    // ---------------------------------------------------------------- 4-9: what Composer knows

    /** 4 */
    public function testAVendorClassInTheClassMapIsOverridden()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a'; }\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array( 'Acme\\Mapped' => 'extension/a/classes/mapped.php' ), $this->overrideMap() );
        $override = $this->stateFile()['overrides']['Acme\\Mapped'];
        $this->assertSame( 'vendor', $override['kind'] );
        $this->assertSame( 'vendor/acme/lib/src/Mapped.php', $override['replaced'] );
        $this->assertSame( sha1_file( "$this->root/vendor/acme/lib/src/Mapped.php" ), $override['replaced_sha1'] );
        $this->assertSame( array( 'acme/lib', '1.2.3' ), array( $override['package'], $override['version'] ) );
        $this->assertSame( 'a', $override['extension'] );
    }

    /** 5 */
    public function testAVendorClassFoundThroughPsr4TakesTheLongestPrefixAndTheFirstDirectoryWithTheFile()
    {
        $this->composer( array(), array( 'Acme\\' => array( 'vendor/acme/lib/src' ),
                                         'Acme\\Deep\\' => array( 'vendor/acme/deep/one', 'vendor/acme/deep/two' ) ) );
        $this->file( 'vendor/acme/lib/src/Deep/Thing.php', "<?php\nnamespace Acme\\Deep;\nclass Thing {}\n" );
        $this->file( 'vendor/acme/deep/two/Thing.php', "<?php\nnamespace Acme\\Deep;\nclass Thing {}\n" );
        $this->file( 'extension/a/classes/thing.php', "<?php\nnamespace Acme\\Deep;\nclass Thing {}\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array( 'Acme\\Deep\\Thing' => 'extension/a/classes/thing.php' ), $this->overrideMap() );
        $override = $this->stateFile()['overrides']['Acme\\Deep\\Thing'];
        $this->assertSame( 'vendor/acme/deep/two/Thing.php', $override['replaced'] );
        $this->assertSame( array( 'acme/deep', '2.0.0' ), array( $override['package'], $override['version'] ) );
    }

    /** 6 */
    public function testAVendorClassFoundThroughPsr0IsOverridden()
    {
        $this->composer( array(), array(), array( 'Old_' => array( 'vendor/old/lib' ) ) );
        $this->file( 'vendor/old/lib/Old/Thing.php', "<?php\nclass Old_Thing {}\n" );
        $this->file( 'extension/a/classes/oldthing.php', "<?php\nclass Old_Thing {}\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array( 'Old_Thing' => 'extension/a/classes/oldthing.php' ), $this->overrideMap() );
        $this->assertSame( 'vendor/old/lib/Old/Thing.php', $this->stateFile()['overrides']['Old_Thing']['replaced'] );
    }

    /** 7 */
    public function testAnExtensionClassInAVendorNamespaceWithoutAVendorFileStaysAnExtensionClass()
    {
        $this->file( 'extension/a/classes/newone.php', "<?php\nnamespace Acme;\nclass NewOne {}\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array(), $this->overrideMap() );
        $this->scan( array( 'a' ), array(), 'e' );
        $this->assertSame( 'extension/a/classes/newone.php', $this->extensionMap()['Acme\\NewOne'] ?? null );
    }

    /** 8 */
    public function testAClassInAnExtensionsOwnVendorIsNeverAnOverride()
    {
        $this->file( 'extension/a/vendor/acme/lib/src/Mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a-vendor'; }\n" );
        $this->file( 'extension/a/vendor/other/Thing.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( array(), $this->overrideMap() );
    }

    /** 9 */
    public function testAComposerInstalledExtensionDoesNotOverrideItself()
    {
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php', 'Own\\Thing' => 'extension/own/classes/Thing.php' ) );
        $this->file( 'extension/own/classes/Thing.php', "<?php\nnamespace Own;\nclass Thing {}\n" );
        $this->scan( array( 'own' ) );
        $this->assertSame( array(), $this->overrideMap() );
        $this->assertSame( array(), $this->stateFile()['overrides'] );
    }

    // ---------------------------------------------------------------- 10-14: the first registered wins

    /** 10 */
    public function testOfTwoActiveExtensionsTheEarlierOneWinsAndTheOtherIsSkippedWithANotice()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'a'; }\n" );
        $this->file( 'extension/b/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'b'; }\n" );
        $generator = $this->scan( array( 'b', 'a' ) );
        $this->assertSame( array( 'eZFixtureKernel' => 'extension/b/classes/ezfixturekernel.php' ), $this->overrideMap() );
        $messages = implode( "\n", $generator->getMessages() );
        $this->assertStringContainsString( '1 override(s) found in more than one copy; the first registered copy wins', $messages );
        $this->assertStringContainsString( '  eZFixtureKernel: kept extension/b/classes/ezfixturekernel.php; left out extension/a/classes/ezfixturekernel.php', $messages );
        $this->assertStringNotContainsString( 'eZFixtureKernel', implode( "\n", $generator->getWarnings() ), 'a notice, not a warning' );
        $skipped = $this->stateFile()['overrides']['eZFixtureKernel']['skipped'];
        $this->assertSame( 'extension/a/classes/ezfixturekernel.php', $skipped[0]['file'] );
        $this->assertSame( 'b comes before a in the active extensions', $skipped[0]['rule'] );
    }

    /** 11 */
    public function testSwappingTheOrderSwapsTheWinnerAndTheDoctorSaysTheWinnerChanged()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->file( 'extension/b/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( array( 'b', 'a' ) );
        $generator = $this->scan( array( 'a', 'b' ) );
        $this->assertSame( array( 'eZFixtureKernel' => 'extension/a/classes/ezfixturekernel.php' ), $this->overrideMap() );
        $this->assertStringContainsString( 'The winning copy of eZFixtureKernel changed since the last generation', implode( "\n", $generator->getMessages() ) );
        $winner = self::levels( $this->doctor()->check(), expAutoloadOverridesDoctor::NOTICE, 'winner' );
        $this->assertCount( 1, $winner );
        $this->assertStringContainsString( 'extension/b/classes/ezfixturekernel.php -> extension/a/classes/ezfixturekernel.php', $winner[0][2] );
    }

    /** 12 */
    public function testActiveExtensionsComeBeforeSiteAccessExtensionsAndSiteAccessesInTheirOrder()
    {
        $this->file( 'extension/aaa/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->file( 'extension/zzz/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( array( 'zzz' ), array( 'aaa' ) );
        $this->assertSame( 'extension/zzz/classes/ezfixturekernel.php', $this->overrideMap()['eZFixtureKernel'], 'the global one, not the first by name' );
        $this->assertStringContainsString( 'zzz is a global active extension', $this->stateFile()['overrides']['eZFixtureKernel']['skipped'][0]['rule'] );

        // two siteaccesses: the one earlier in AvailableSiteAccessList; an extension listed again keeps its place
        $generator = $this->scan( array( 'none' ), array( 'zzz', 'aaa', 'zzz' ) );
        $this->assertSame( array( 'none', 'zzz', 'aaa' ), $generator->extensionOrder() );
        $this->assertSame( 'extension/zzz/classes/ezfixturekernel.php', $this->overrideMap()['eZFixtureKernel'] );
        $this->assertStringContainsString( 'AvailableSiteAccessList', $this->stateFile()['overrides']['eZFixtureKernel']['skipped'][0]['rule'] );
    }

    /** 13 */
    public function testOfTwoFilesInOneExtensionTheLowerPathWins()
    {
        $this->file( 'extension/a/classes/z.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->file( 'extension/a/classes/b/inner.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->file( 'extension/a/classes/a.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( array( 'a' ) );
        $this->assertSame( 'extension/a/classes/a.php', $this->overrideMap()['eZFixtureKernel'] );
        $skipped = $this->stateFile()['overrides']['eZFixtureKernel']['skipped'];
        $this->assertSame( array( 'extension/a/classes/b/inner.php', 'extension/a/classes/z.php' ), array_column( $skipped, 'file' ) );
        $this->assertStringContainsString( 'lower path in byte order', $skipped[0]['rule'] );
    }

    /** 14 */
    public function testTheDependencyOrderOfExtensionOrderingDecides()
    {
        // ExtensionOrdering=enabled: eZExtension::activeExtensions() returns the list sorted by the dependencies
        // (ezpTopologicalSort), and the scan takes that list as it is. Here a is loaded after b.
        $sort = new ezpTopologicalSort( array( 'a' => array( 'b' ), 'b' => array() ) );
        $ordered = $sort->sort();
        $this->assertSame( array( 'b', 'a' ), $ordered );
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->file( 'extension/b/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( $ordered );
        $this->assertSame( 'extension/b/classes/ezfixturekernel.php', $this->overrideMap()['eZFixtureKernel'] );
        $method = new ReflectionMethod( 'eZAutoloadGenerator', 'activeExtensionNames' );
        $source = implode( '', array_slice( file( $method->getFileName() ), $method->getStartLine(), $method->getEndLine() - $method->getStartLine() ) );
        $this->assertStringContainsString( 'eZExtension::activeExtensions()', $source, 'the same list the runtime uses' );
    }

    // ---------------------------------------------------------------- 15-16: state and what is read

    /** 15 */
    public function testAChangedReplacedFileIsAWarningWithBothVersions()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped {}\n" );
        $this->scan( array( 'a' ) );
        $this->file( 'vendor/acme/lib/src/Mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'vendor 1.2.4'; }\n" );
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php' ), array(), array(), false, '1.2.4' );
        $before = self::levels( $this->doctor()->check(), expAutoloadOverridesDoctor::WARNING, 'replaced' );
        $this->assertCount( 1, $before, 'the doctor sees it before the next generation' );
        $generator = $this->scan( array( 'a' ) );
        $warnings = implode( "\n", $generator->getWarnings() );
        $this->assertStringContainsString( 'The file the override of Acme\\Mapped replaces has changed since the last generation', $warnings );
        $this->assertStringContainsString( '(version 1.2.3 -> 1.2.4)', $warnings );
        $state = $this->stateFile();
        $this->assertSame( sha1_file( "$this->root/vendor/acme/lib/src/Mapped.php" ), $state['overrides']['Acme\\Mapped']['replaced_sha1'] );
        $this->assertSame( '1.2.3', $state['replaced_changed']['Acme\\Mapped']['old_version'] );
        $this->assertSame( array( 'Acme\\Mapped' => 'extension/a/classes/mapped.php' ), $this->overrideMap(), 'never blocks' );
    }

    /** 16 */
    public function testNothingButComposersGeneratedMapsAndTheSiteIniListsIsRead()
    {
        $this->file( 'composer.json', '{ this is not read' );
        $this->file( 'extension/a/composer.json', '{ nor this' );
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped {}\n" );
        $this->file( 'extension/a/classes/other.php', "<?php\nnamespace Acme\\Sub;\nclass Other {}\n" );
        $generator = $this->scan( array( 'a' ) );
        $this->assertNotEmpty( $generator->reads );
        $this->assertSame( array(), array_diff( $generator->reads, array( 'autoload_classmap.php', 'autoload_psr4.php', 'autoload_namespaces.php', 'autoload_real.php', 'installed.json' ) ) );
        $this->assertSame( count( $generator->reads ), count( array_unique( $generator->reads ) ), 'each read once per run' );
        $source = (string)file_get_contents( ( new ReflectionClass( 'eZAutoloadGenerator' ) )->getFileName() );
        $this->assertStringNotContainsString( 'composer.json', $source );
        $this->assertDoesNotMatchRegularExpression( "/eZINI::(instance|getSiteAccessIni)\\(\\s*'(?!site\\.ini)/", $source, 'no settings file of its own' );
        $this->assertDoesNotMatchRegularExpression( "/getSiteAccessIni\\(\\s*\\\$siteAccess,\\s*'(?!site\\.ini)/", $source );
    }

    // ---------------------------------------------------------------- 17-20, 23: the runtime

    /** 17 */
    public function testTheOverrideLoaderIsFirstThenComposerThenTheRest()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a'; }\n" );
        $this->scan( array( 'a' ) );
        $result = $this->runtime( array() );
        $this->assertSame( array( 'expOverrideAutoloader::load', 'Composer\\Autoload\\ClassLoader::loadClass', 'expAutoloadRenamedClassViews', 'ezpAutoloader::autoload' ),
                           $result['loaders'] );
    }

    /** 18 */
    public function testAnOverriddenVendorClassLoadsTheOverride()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a'; }\n" );
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'a'; }\n" );
        $this->scan( array( 'a' ) );
        $result = $this->runtime( array( 'Acme\\Mapped', 'eZFixtureKernel' ) );
        $this->assertSame( array( 'Acme\\Mapped' => 'extension/a/classes/mapped.php', 'eZFixtureKernel' => 'extension/a/classes/ezfixturekernel.php' ), $result['files'] );
    }

    /** 19 */
    public function testWithTheSwitchOffOrUndefinedNothingChanges()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a'; }\n" );
        $this->scan( array( 'a' ) );
        foreach ( array( 'false', null ) as $constant )
        {
            $result = $this->runtime( array( 'Acme\\Mapped' ), $constant );
            $this->assertSame( array( 'Composer\\Autoload\\ClassLoader::loadClass', 'expAutoloadRenamedClassViews', 'ezpAutoloader::autoload' ), $result['loaders'] );
            $this->assertSame( 'vendor/acme/lib/src/Mapped.php', $result['files']['Acme\\Mapped'] );
        }
        // without overrides the queue is the one an installation always had, also with the switch on
        $this->scan( array( 'a-without-overrides' ) );
        $result = $this->runtime( array(), 'true' );
        $this->assertSame( array( 'Composer\\Autoload\\ClassLoader::loadClass', 'expAutoloadRenamedClassViews', 'ezpAutoloader::autoload' ), $result['loaders'] );
    }

    /** 20 */
    public function testAnOverrideArrayWithoutAStateFileIsStillLoadedAndTheDoctorAsksForARegeneration()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel { const FROM = 'a'; }\n" );
        $this->file( 'var/autoload/ezp_override.php', "<?php\nreturn array(\n      'eZFixtureKernel' => 'extension/a/classes/ezfixturekernel.php',\n    );\n\n?>\n" );
        $result = $this->runtime( array( 'eZFixtureKernel' ) );
        $this->assertSame( 'extension/a/classes/ezfixturekernel.php', $result['files']['eZFixtureKernel'] );
        $state = self::levels( $this->doctor()->check(), expAutoloadOverridesDoctor::WARNING, 'state' );
        $this->assertCount( 1, $state );
        $this->assertStringContainsString( 'has no state file', $state[0][2] );
    }

    /** 23 */
    public function testInAPlatformProjectComposerComesFirstAndTheOverrideLoaderStillGoesInFront()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const FROM = 'a'; }\n" );
        $this->scan( array( 'a' ) );
        $result = $this->runtime( array( 'Acme\\Mapped' ), 'true', true );
        $this->assertSame( 'expOverrideAutoloader::load', $result['loaders'][0] );
        $this->assertSame( 'Composer\\Autoload\\ClassLoader::loadClass', $result['loaders'][1] );
        $this->assertSame( 'extension/a/classes/mapped.php', $result['files']['Acme\\Mapped'] );
    }

    // ---------------------------------------------------------------- 21, 22: doctor failures

    /** 21 */
    public function testAnOverrideFileInsideTheEngineArchiveIsAFailure()
    {
        $this->file( 'extension/a/classes/ezfixturekernel.php', "<?php\nclass eZFixtureKernel {}\n" );
        $this->scan( array( 'a' ) );
        $findings = $this->doctor( array( 'archiveFiles' => array( 'kernel/classes/ezfixturekernel.php', 'extension/a/classes/ezfixturekernel.php' ) ) )->check();
        $this->assertCount( 1, self::levels( $findings, expAutoloadOverridesDoctor::FAIL, 'archive' ) );
        $this->assertSame( expAutoloadOverridesDoctor::FAIL, expAutoloadOverridesDoctor::status( $findings ) );
        $this->assertSame( expAutoloadOverridesDoctor::PASS, expAutoloadOverridesDoctor::status(
            $this->doctor( array( 'archiveFiles' => array( 'kernel/classes/ezfixturekernel.php' ) ) )->check() ) );
    }

    /** 22 */
    public function testAKernelClassInComposersClassMapIsAFailure()
    {
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php', 'eZFixtureKernel' => 'vendor/acme/lib/src/Mapped.php' ) );
        $findings = $this->doctor()->check();
        $fail = self::levels( $findings, expAutoloadOverridesDoctor::FAIL, 'composer' );
        $this->assertCount( 1, $fail );
        $this->assertStringContainsString( 'eZFixtureKernel', $fail[0][2] );
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php' ) );
        $this->assertCount( 1, self::levels( $this->doctor()->check(), expAutoloadOverridesDoctor::PASS, 'composer' ) );
    }

    // ---------------------------------------------------------------- 24: authoritative class map

    /** 24 */
    public function testAnAuthoritativeClassMapGivesTheSameResultsWithoutThePsr4Step()
    {
        $this->file( 'vendor/acme/deep/two/Thing.php', "<?php\nnamespace Acme\\Deep;\nclass Thing {}\n" );
        $this->file( 'vendor/old/lib/Old/Thing.php', "<?php\nclass Old_Thing {}\n" );
        $this->composer( array( 'Acme\\Mapped' => 'vendor/acme/lib/src/Mapped.php', 'Acme\\Deep\\Thing' => 'vendor/acme/deep/two/Thing.php',
                                'Old_Thing' => 'vendor/old/lib/Old/Thing.php' ),
                         array( 'Acme\\' => array( 'vendor/acme/lib/src' ) ), array( 'Old_' => array( 'vendor/old/lib' ) ), true );
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped {}\n" );
        $this->file( 'extension/a/classes/thing.php', "<?php\nnamespace Acme\\Deep;\nclass Thing {}\n" );
        $this->file( 'extension/a/classes/oldthing.php', "<?php\nclass Old_Thing {}\n" );
        $this->file( 'extension/a/classes/newone.php', "<?php\nnamespace Acme;\nclass NewOne {}\n" );
        $generator = $this->scan( array( 'a' ) );
        $state = $this->stateFile()['overrides'];
        $this->assertSame( array( 'Acme\\Deep\\Thing', 'Acme\\Mapped', 'Old_Thing' ), array_keys( $state ) );
        $this->assertSame( 'vendor/acme/deep/two/Thing.php', $state['Acme\\Deep\\Thing']['replaced'] );
        $this->assertSame( 'vendor/old/lib/Old/Thing.php', $state['Old_Thing']['replaced'] );
        $this->assertNotContains( 'autoload_psr4.php', $generator->reads );
        $this->assertNotContains( 'autoload_namespaces.php', $generator->reads );
    }

    // ---------------------------------------------------------------- 25-30: extension over extension

    /** 25 */
    public function testOfTwoExtensionsDeclaringTheSameClassTheEarlierWinsAndTheOtherIsLeftOut()
    {
        $this->file( 'extension/b/classes/shared.php', "<?php\nclass FixtureShared { const FROM = 'b'; }\n" );
        $this->file( 'extension/a/classes/shared.php', "<?php\nclass FixtureShared { const FROM = 'a'; }\n" );
        $generator = $this->scan( array( 'b', 'a' ) );
        $override = $this->stateFile()['overrides']['FixtureShared'];
        $this->assertSame( array( 'extension', 'extension/b/classes/shared.php' ), array( $override['kind'], $override['file'] ) );
        $this->assertSame( 'extension/a/classes/shared.php', $override['skipped'][0]['file'] );
        $this->assertStringContainsString( '  FixtureShared: kept extension/b/classes/shared.php; left out extension/a/classes/shared.php', implode( "\n", $generator->getMessages() ) );
        // the extension array walks the active extensions in the same order: it names the winner and leaves the
        // other copy out, so the override array does not repeat it
        $this->assertSame( array(), $this->overrideMap() );
        $this->scan( array( 'b', 'a' ), array(), 'e' );
        $this->assertSame( 'extension/b/classes/shared.php', $this->extensionMap()['FixtureShared'] );
        $this->assertNotContains( 'extension/a/classes/shared.php', $this->extensionMap() );
    }

    /** 26 */
    public function testSwappingTwoExtensionsSwapsTheWinnerOfTheirClass()
    {
        $this->file( 'extension/b/classes/shared.php', "<?php\nclass FixtureShared {}\n" );
        $this->file( 'extension/a/classes/shared.php', "<?php\nclass FixtureShared {}\n" );
        $this->scan( array( 'b', 'a' ) );
        $this->scan( array( 'a', 'b' ) );
        $this->assertSame( 'extension/a/classes/shared.php', $this->stateFile()['overrides']['FixtureShared']['file'] );
        $winner = self::levels( $this->doctor()->check(), expAutoloadOverridesDoctor::NOTICE, 'winner' );
        $this->assertCount( 1, $winner );
        $this->scan( array( 'a', 'b' ), array(), 'e' );
        $this->assertSame( 'extension/a/classes/shared.php', $this->extensionMap()['FixtureShared'] );
    }

    /** 27 */
    public function testThreeCopiesAcrossActiveAndSiteAccessExtensions()
    {
        foreach ( array( 'd', 'c', 'a' ) as $ext )
            $this->file( "extension/$ext/classes/shared.php", "<?php\nclass FixtureShared {}\n" );
        $this->scan( array( 'a' ), array( 'd', 'c' ) );
        $override = $this->stateFile()['overrides']['FixtureShared'];
        $this->assertSame( 'extension/a/classes/shared.php', $override['file'] );
        $this->assertSame( array( 'extension/d/classes/shared.php', 'extension/c/classes/shared.php' ), array_column( $override['skipped'], 'file' ) );
        $this->scan( array( 'a' ), array( 'd', 'c' ), 'e' );
        $this->assertSame( 'extension/a/classes/shared.php', $this->extensionMap()['FixtureShared'] );
    }

    /** 28 */
    public function testTheWinningExtensionsCopyIsTheOneLoaded()
    {
        $this->file( 'extension/b/classes/shared.php', "<?php\nclass FixtureShared { const FROM = 'b'; }\n" );
        $this->file( 'extension/a/classes/shared.php', "<?php\nclass FixtureShared { const FROM = 'a'; }\n" );
        $this->scan( array( 'b', 'a' ) );
        $this->scan( array( 'b', 'a' ), array(), 'e' );
        $result = $this->runtime( array( 'FixtureShared' ) );
        $this->assertSame( 'extension/b/classes/shared.php', $result['files']['FixtureShared'] );
    }

    /** 29 */
    public function testTheSameLibraryInTheVendorOfTwoExtensionsIsNoOverride()
    {
        foreach ( array( 'a', 'b' ) as $ext )
            $this->file( "extension/$ext/vendor/acme/tool/src/Tool.php", "<?php\nnamespace Acme\\Tool;\nclass Tool {}\n" );
        $this->scan( array( 'a', 'b' ) );
        $this->assertSame( array(), $this->overrideMap() );
        $this->assertSame( array(), $this->stateFile()['overrides'] );
        $this->scan( array( 'a', 'b' ), array(), 'e' );
        $this->assertSame( 'extension/a/vendor/acme/tool/src/Tool.php', $this->extensionMap()['Acme\\Tool\\Tool'], 'as today' );
    }

    /** 30 */
    public function testAClassOfAnActiveAndAnInactiveExtensionIsNoOverride()
    {
        $this->file( 'extension/aaa/classes/once.php', "<?php\nclass FixtureOnce {}\n" );
        $this->file( 'extension/zzz/classes/once.php', "<?php\nclass FixtureOnce {}\n" );
        $this->scan( array( 'zzz' ) );
        $this->assertSame( array(), $this->stateFile()['overrides'] );
        $this->scan( array( 'zzz' ), array(), 'e' );
        $this->assertSame( 'extension/zzz/classes/once.php', $this->extensionMap()['FixtureOnce'], 'the active copy, not the first by name' );
    }

    // ---------------------------------------------------------------- 31: deploy

    /** 31 */
    public function testAChangedReplacedFileNeverStopsTheDeploy()
    {
        $this->file( 'extension/a/classes/mapped.php', "<?php\nnamespace Acme;\nclass Mapped {}\n" );
        $this->scan( array( 'a' ) );
        $this->file( 'vendor/acme/lib/src/Mapped.php', "<?php\nnamespace Acme;\nclass Mapped { const CHANGED = true; }\n" );
        $findings = $this->doctor()->check();
        $this->assertCount( 1, self::levels( $findings, expAutoloadOverridesDoctor::WARNING, 'replaced' ) );
        $this->assertSame( expAutoloadOverridesDoctor::PASS, expAutoloadOverridesDoctor::status( $findings ) );

        $velocity = ( new ReflectionClass( 'expVelocity' ) )->newInstanceWithoutConstructor();
        $deploy = new expAutoloadOverridesTestDeploy( $velocity );
        $step = $deploy->checkStep();
        $this->assertSame( 'autoload-overrides-check', $step['id'] );
        $deploy->answer = array( 0, array( 'WARNING replaced  the file the override of Acme\\Mapped replaces has changed', 'PASS' ) );
        list( $ok, $message ) = call_user_func( $step['run'] );
        $this->assertTrue( $ok, 'a warning: the deploy goes on' );
        $this->assertStringContainsString( 'WARNING replaced', $message, 'and prints it' );
        $deploy->answer = array( 1, array( 'FAIL    archive   the override file ...', 'FAIL' ) );
        list( $ok ) = call_user_func( $step['run'] );
        $this->assertFalse( $ok, 'a FAIL stops it' );
    }
}

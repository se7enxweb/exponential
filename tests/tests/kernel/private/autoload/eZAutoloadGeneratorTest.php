<?php
/**
 * eZAutoloadGenerator (bin/php/ezpgenerateautoloads.php) on an extension made for the test: the run mode chosen by
 * the options, which files are scanned (tests, settings and the .autoloadignore entries left out, blank lines and
 * comments in it ignored; the tests/ of every extension and of every package vendored in one left out of the
 * extension and kernel override arrays, also under a relative extension root, and only that directory, never
 * tests_old/), which declarations become entries (classes, interfaces, traits and enums, namespaced or not, never
 * "Foo::class" or an anonymous class), duplicates and kernel classes refused with a warning, the written file, the
 * option checks and the tests autoload (eZAutoloadGenerator::testsClassMap(), ezpAutoloader::enableTests()).
 *
 * No database. The extension lives under var/tmp and is removed in tearDown(); the autoload files are written only
 * there.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZAutoloadGeneratorTestGenerator extends eZAutoloadGenerator
{
    /** @var array|null extension roots used instead of the INI setting, when set */
    public $roots = null;

    /**
     * @var array|null active extensions used instead of the INI setting, when set; none by default, so a test never
     * reads site.ini (which loads eZExecution and leaves its exception handler behind)
     */
    public $active = array();

    protected function activeExtensionNames()
    {
        return $this->active !== null ? $this->active : parent::activeExtensionNames();
    }

    protected function getExtensionRoots()
    {
        return $this->roots !== null ? $this->roots : parent::getExtensionRoots();
    }

    public function arrays()
    {
        return $this->autoloadArrays;
    }

    public function mask()
    {
        return $this->mask;
    }

    public function files()
    {
        return $this->fetchFiles();
    }

    public function classes( array $files, $mode )
    {
        return $this->getClassFileList( $files, $mode );
    }

    public function useExtensionClasses( array $classes )
    {
        $this->runtimeExtensionClasses = $classes;
    }
}

class eZAutoloadGeneratorTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $name;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        $this->name = 'k1autoload' . getmypid() . mt_rand( 1000, 9999 );
        $this->dir = 'var/tmp/phpunit-k1b-autoload-' . getmypid() . '-' . mt_rand();
        mkdir( "$this->dir/$this->name", 0755, true );
    }

    protected function tearDown(): void
    {
        if ( !is_dir( $this->dir ) )
            return;
        // the links a test made first: eZDir::recursiveDelete() follows a link to a folder, and whether it met the
        // link or its target first depended on the order the directory was listed in (warnings, files left behind)
        $links = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ),
                                                RecursiveIteratorIterator::SELF_FIRST );
        $found = array();
        foreach ( $links as $path => $info )
        {
            if ( is_link( $path ) )
                $found[] = $path;
        }
        foreach ( $found as $path )
            unlink( $path );
        eZDir::recursiveDelete( $this->dir );
    }

    private function file( $path, $code )
    {
        $full = "$this->dir/$this->name/$path";
        if ( !is_dir( dirname( $full ) ) )
            mkdir( dirname( $full ), 0755, true );
        file_put_contents( $full, $code );
    }

    private function generator( array $options = array() )
    {
        $options += array( 'basePath' => "$this->dir/$this->name", 'writeFiles' => false );
        $generator = new eZAutoloadGeneratorTestGenerator( new ezpAutoloadGeneratorOptions( $options ) );
        return $generator;
    }

    private function generated( array $options = array() )
    {
        $generator = $this->generator( $options );
        $generator->buildAutoloadArrays();
        $arrays = $generator->arrays();
        $entries = array();
        if ( isset( $arrays[eZAutoloadGenerator::MODE_SINGLE_EXTENSION] ) )
        {
            preg_match_all( "/'(.+?)'\s+=> '(.+?)',/", $arrays[eZAutoloadGenerator::MODE_SINGLE_EXTENSION], $m, PREG_SET_ORDER );
            foreach ( $m as $match )
                $entries[stripslashes( $match[1] )] = $match[2];
        }
        return array( $generator, $entries );
    }

    // ---------------------------------------------------------------- modes

    public function testModeFollowsTheOptions()
    {
        $cwd = getcwd();
        $this->assertSame( eZAutoloadGenerator::MODE_SINGLE_EXTENSION, $this->generator()->mask() );
        $this->assertSame( eZAutoloadGenerator::MODE_EXTENSION, $this->generator( array( 'basePath' => $cwd ) )->mask() );
        $this->assertSame( eZAutoloadGenerator::MODE_EXTENSION,
                           $this->generator( array( 'basePath' => $cwd, 'searchExtensionFiles' => false ) )->mask(), 'nothing chosen: extensions' );
        $this->assertSame( eZAutoloadGenerator::MODE_KERNEL | eZAutoloadGenerator::MODE_EXTENSION | eZAutoloadGenerator::MODE_TESTS,
                           $this->generator( array( 'basePath' => $cwd, 'searchKernelFiles' => true, 'searchTestFiles' => true ) )->mask() );
        $this->assertSame( eZAutoloadGenerator::MODE_KERNEL_OVERRIDE,
                           $this->generator( array( 'basePath' => $cwd, 'searchKernelOverride' => true, 'searchKernelFiles' => true ) )->mask() );
        $generator = $this->generator( array( 'basePath' => $cwd ) );
        $generator->setMode( eZAutoloadGenerator::MODE_TESTS );
        $this->assertSame( eZAutoloadGenerator::MODE_TESTS, $generator->mask() );
        $generator->setMode( 0 );
        $generator->setMode( 'x' );
        $this->assertSame( eZAutoloadGenerator::MODE_TESTS, $generator->mask() );
    }

    public function testOptionsAreChecked()
    {
        $options = new ezpAutoloadGeneratorOptions();
        $this->assertSame( getcwd(), $options->basePath );
        $this->assertTrue( $options->searchExtensionFiles );
        $this->assertTrue( $options->writeFiles );
        foreach ( array( array( 'basePath', 1 ), array( 'outputDir', array() ), array( 'writeFiles', 'yes' ), array( 'excludeDirs', 'a' ) ) as $bad )
        {
            try
            {
                $options->{$bad[0]} = $bad[1];
                $this->fail( "{$bad[0]} accepted a wrong type" );
            }
            catch ( ezcBaseValueException $e )
            {
            }
        }
        $this->expectException( 'ezcBasePropertyNotFoundException' );
        $options->k1NoSuchOption = true;
    }

    // ---------------------------------------------------------------- declarations

    public function testDeclarationsBecomeEntries()
    {
        $p = $this->name;
        $this->file( 'classes/plain.php', "<?php\nclass {$p}Plain {}\nfinal class {$p}Final {}\nabstract class {$p}Abstract {}\ninterface {$p}Interface {}\ntrait {$p}Trait {}\n" );
        $this->file( 'classes/ns.php', "<?php\nnamespace K1\\{$p}\\Sub;\nclass Inside { function f() { return Other::class; } }\n" );
        $this->file( 'classes/braced.php', "<?php\nnamespace K1\\{$p}Braced {\n    class InBraces {}\n}\n" );
        $this->file( 'classes/anon.php', "<?php\nclass {$p}Factory { function make() { return new class {}; } }\n" );
        list( $generator, $entries ) = $this->generated();
        $this->assertSame( array(
            "K1\\{$p}Braced\\InBraces" => 'classes/braced.php',
            "K1\\{$p}\\Sub\\Inside" => 'classes/ns.php',
            "{$p}Abstract" => 'classes/plain.php',
            "{$p}Factory" => 'classes/anon.php',
            "{$p}Final" => 'classes/plain.php',
            "{$p}Interface" => 'classes/plain.php',
            "{$p}Plain" => 'classes/plain.php',
            "{$p}Trait" => 'classes/plain.php',
        ), $entries );
        $this->assertSame( array(), $generator->getWarnings() );
    }

    public function testClassInTheGlobalBracedNamespaceHasNoLeadingBackslash()
    {
        $p = $this->name;
        $this->file( 'classes/mixed.php', "<?php\nnamespace K1\\{$p} {\n    class Named {}\n}\nnamespace {\n    class {$p}Global {}\n}\n" );
        list( , $entries ) = $this->generated();
        $this->assertSame( array( "K1\\{$p}\\Named" => 'classes/mixed.php', "{$p}Global" => 'classes/mixed.php' ), $entries );
    }

    /**
     * A method called class (extension/expservices' expObjectServices::class(), an ezjscore call) is not a
     * declaration: it gave an entry with the blank class name ' '.
     */
    public function testAMethodCalledClassIsNoDeclaration()
    {
        $p = $this->name;
        $this->file( 'classes/methods.php', "<?php\nclass {$p}Services\n{\n    public static function class( \$args ) { return 1; }\n"
                                          . "    function enum() { return \$this->class( 1 ) + static::class( 2 ); }\n"
                                          . "    function nullsafe( \$o ) { return \$o?->class( 3 ); }\n}\n" );
        list( $generator, $entries ) = $this->generated();
        $this->assertSame( array( "{$p}Services" => 'classes/methods.php' ), $entries );
        $this->assertSame( array(), $generator->getWarnings() );

        $tokens = token_get_all( "<?php class A {} function class() {}" );
        $keys = array_keys( array_filter( $tokens, function ( $t ) { return is_array( $t ) && $t[0] === T_CLASS; } ) );
        $this->assertTrue( eZAutoloadGenerator::declaresName( $tokens, $keys[0] ) );
        $this->assertFalse( eZAutoloadGenerator::declaresName( $tokens, $keys[1] ) );
    }

    public function testEnumsBecomeEntries()
    {
        if ( PHP_VERSION_ID < 80100 )
            $this->markTestSkipped( 'enums need PHP 8.1' );
        $p = $this->name;
        $this->file( 'classes/enum.php', "<?php\nenum {$p}Suit: string { case Hearts = 'H'; }\nenum {$p}Plain { case A; }\n" );
        list( , $entries ) = $this->generated();
        $this->assertSame( array( "{$p}Plain" => 'classes/enum.php', "{$p}Suit" => 'classes/enum.php' ), $entries );
    }

    public function testDuplicatesAndKernelClassesAreRefused()
    {
        $p = $this->name;
        $this->file( 'classes/a.php', "<?php\nclass {$p}Twice {}\n" );
        $this->file( 'classes/b.php', "<?php\nclass {$p}Twice {}\nclass eZINI {}\n" );
        $messages = array();
        $generator = $this->generator();
        $generator->setOutputCallback( function ( $message, $type ) use ( &$messages ) { $messages[] = $type; } );
        $generator->buildAutoloadArrays();
        preg_match_all( "/'(.+?)'\s+=>/", $generator->arrays()[eZAutoloadGenerator::MODE_SINGLE_EXTENSION], $m );
        $this->assertSame( array( "{$p}Twice" ), $m[1] );
        $warnings = $generator->getWarnings();
        $this->assertCount( 2, $warnings );
        $this->assertStringContainsString( "Class {$p}Twice in file classes/b.php is already defined in:\nclasses/a.php", $warnings[0] );
        $this->assertStringContainsString( 'Class eZINI in file classes/b.php is already defined in:', $warnings[1] );
        $this->assertStringContainsString( '(autoload/ezp_kernel.php)', $warnings[1] );
        $this->assertSame( array( 'warning', 'warning' ), $messages );
    }

    // ---------------------------------------------------------------- files

    public function testOnlyPhpFilesOutsideSettingsAndTemplatesAreScanned()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'tests/kept.php', "<?php\nclass {$p}InTests {}\n" );
        $this->file( 'settings/skip.php', "<?php\nclass {$p}InSettings {}\n" );
        $this->file( 'templates/skip.php', "<?php\nclass {$p}InTemplates {}\n" );
        $this->file( 'notes.txt', "class {$p}Text {}\n" );
        $files = $this->generator()->files();
        $this->assertSame( array( eZAutoloadGenerator::MODE_SINGLE_EXTENSION => array( 'classes/keep.php', 'tests/kept.php' ) ), $files );
        list( , $entries ) = $this->generated();
        $this->assertSame( array( "{$p}InTests", "{$p}Keep" ), array_keys( $entries ) );
    }

    public function testIgnoreFileAndExcludeDirsApplyToAnExtensionGivenByItsPath()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'vendorish/skip.php', "<?php\nclass {$p}Ignored {}\n" );
        $this->file( 'old/skip.php', "<?php\nclass {$p}Old {}\n" );
        $this->file( '.autoloadignore', "\n# a comment, then a blank line\n\nvendorish\n" );
        list( , $entries ) = $this->generated( array( 'excludeDirs' => array( 'old' ) ) );
        $this->assertSame( array( "{$p}Keep" ), array_keys( $entries ) );
        list( , $entries ) = $this->generated();
        $this->assertSame( array( "{$p}Keep", "{$p}Old" ), array_keys( $entries ) );
    }

    public function testIgnoreEntriesApplyInsideALinkedExtension()
    {
        // An extension folder that links out of the installation (a folder several installations share) is walked
        // under its real path; the entries naming paths in it must still apply there (digg.one, 2026-11-29: old
        // copies of kernel classes in shared extensions became kernel overrides)
        $p = $this->name;
        $shared = "$this->dir/shared-$p";
        foreach ( array( 'linked', 'whole' ) as $ext )
        {
            mkdir( "$shared/$ext/classes", 0755, true );
            mkdir( "$shared/$ext/old", 0755, true );
            file_put_contents( "$shared/$ext/classes/keep.php", "<?php\nclass {$p}Keep{$ext} {}\n" );
            file_put_contents( "$shared/$ext/old/copy.php", "<?php\nclass {$p}Old{$ext} {}\n" );
        }
        $this->file( 'extension/own/classes/own.php', "<?php\nclass {$p}Own {}\n" );
        $this->file( 'extension/own/old/copy.php', "<?php\nclass {$p}OwnOld {}\n" );
        if ( !@symlink( realpath( "$shared/linked" ), "$this->dir/$p/extension/linked" )
             || !@symlink( realpath( "$shared/whole" ), "$this->dir/$p/extension/whole" ) )
            $this->markTestSkipped( 'symbolic links are not available here' );
        $this->file( '.autoloadignore', "extension/own/old\nextension/linked/old\nextension/whole\n" );
        foreach ( array( eZAutoloadGenerator::MODE_EXTENSION, eZAutoloadGenerator::MODE_KERNEL_OVERRIDE ) as $mode )
        {
            $generator = $this->generator();
            $generator->setMode( $mode );
            $generator->roots = array( "$this->dir/$p/extension" );
            // the override scan walks active extensions only
            $generator->active = array( 'own', 'linked', 'whole' );
            $files = array_map( 'basename', $generator->files()[$mode] );
            sort( $files );
            $this->assertSame( array( 'keep.php', 'own.php' ), $files, "mode $mode: " . implode( ', ', $generator->files()[$mode] ) );
        }
        $this->assertSame( array(), eZAutoloadGenerator::linkedPackageExclusions( "$this->dir/$p/extension/linked", "$this->dir/$p", array( 'extension/other/old', 'extensionlinked' ) ),
                           'only the entries of that package' );
    }

    public function testSmartyRunsOnTheKernelsOwnEngineWithoutAnExtension()
    {
        // Smarty templates are a kernel feature: the engine is lib/smarty with smarty/smarty from Composer. No
        // extension is required for it (sevenx_smarty is no longer required), and the kernel autoload maps the
        // engine's classes to lib/smarty.
        $root = getcwd();
        $composer = json_decode( file_get_contents( "$root/composer.json" ), true );
        $this->assertArrayNotHasKey( 'se7enxweb/sevenx_smarty', $composer['require'], 'no Smarty extension is required' );
        $this->assertArrayHasKey( 'smarty/smarty', $composer['require'], 'composer.json requires the Smarty library' );
        $kernel = require "$root/autoload/ezp_kernel.php";
        foreach ( array( 'expSmartyRenderer', 'expSmartyOperator', 'expSmartyFunction' ) as $class )
        {
            $this->assertSame( 'lib/smarty/classes/' . strtolower( $class ) . '.php', $kernel[$class] ?? null, "$class is the kernel's" );
            $this->assertFileExists( "$root/lib/smarty/classes/" . strtolower( $class ) . '.php' );
        }
    }

    public function testTestsOfAnExtensionAreLeftOutUnderARelativeExtensionRoot()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'tests/bootstrap.php', "<?php\nclass eZDB {}\nclass {$p}InTests {}\n" );
        foreach ( array( eZAutoloadGenerator::MODE_EXTENSION, eZAutoloadGenerator::MODE_KERNEL_OVERRIDE ) as $mode )
        {
            // The installation's .autoloadignore leaves out var/, so the base is the test directory.
            $generator = $this->generator( array( 'basePath' => $this->dir ) );
            $generator->setMode( $mode );
            // A relative root, as the default "extension" is.
            $generator->roots = array( $this->dir );
            $generator->active = array( $this->name );
            $files = $generator->files();
            $this->assertSame( array( "$this->name/classes/keep.php" ), $files[$mode], "mode $mode" );
        }
    }

    public function testOnlyTheTestsDirectoryItselfIsLeftOut()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'tests/unit/FooTest.php', "<?php\nclass {$p}FooTest {}\n" );
        $this->file( 'tests_old/old.php', "<?php\nclass {$p}Old {}\n" );
        $this->file( 'testsuite/suite.php', "<?php\nclass {$p}Suite {}\n" );
        $this->file( 'tests.php', "<?php\nclass {$p}TestsFile {}\n" );
        $this->file( 'classes/tests/helper.php', "<?php\nclass {$p}Helper {}\n" );
        foreach ( array( eZAutoloadGenerator::MODE_EXTENSION, eZAutoloadGenerator::MODE_KERNEL_OVERRIDE ) as $mode )
        {
            $generator = $this->generator( array( 'basePath' => $this->dir ) );
            $generator->setMode( $mode );
            $generator->roots = array( $this->dir );
            $generator->active = array( $p );
            $files = $generator->files()[$mode];
            sort( $files );
            $this->assertSame( array( "$p/classes/keep.php", "$p/classes/tests/helper.php", "$p/tests.php",
                                      "$p/tests_old/old.php", "$p/testsuite/suite.php" ), $files, "mode $mode" );
        }
    }

    public function testTestsOfAPackageVendoredInAnExtensionAreLeftOut()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'vendor/acme/tool/src/Tool.php', "<?php\nnamespace Acme\\Tool;\nclass Tool {}\n" );
        $this->file( 'vendor/acme/tool/src/tests/Inner.php', "<?php\nnamespace Acme\\Tool\\tests;\nclass Inner {}\n" );
        $this->file( 'vendor/acme/tool/tests/ToolTest.php', "<?php\nnamespace Acme\\Tool\\Tests;\nclass ToolTest {}\n" );
        $this->file( 'vendor/acme/tool/Tests/Fixtures/Fixture.php', "<?php\nnamespace Acme\\Tool\\Tests\\Fixtures;\nclass Fixture {}\n" );
        $this->file( 'vendor/acme/tool/tests_data/Data.php', "<?php\nnamespace Acme\\Tool;\nclass Data {}\n" );
        $this->file( 'vendor/tests/x/y.php', "<?php\nclass {$p}VendorNamedTests {}\n" );
        $generator = $this->generator( array( 'basePath' => $this->dir ) );
        $generator->setMode( eZAutoloadGenerator::MODE_EXTENSION );
        $generator->roots = array( $this->dir );
        $files = $generator->files()[eZAutoloadGenerator::MODE_EXTENSION];
        sort( $files );
        $this->assertSame( array( "$p/classes/keep.php", "$p/vendor/acme/tool/src/Tool.php", "$p/vendor/acme/tool/src/tests/Inner.php",
                                  "$p/vendor/acme/tool/tests_data/Data.php", "$p/vendor/tests/x/y.php" ), $files );
    }

    /**
     * The tests/ exclusions hold for Windows paths (GitHub issue #377): backslashes, forward slashes or both, and
     * the drive letter in either case; only the tests directory of that extension itself, as on Linux.
     */
    public function testTestsExclusionsMatchWindowsPathsWithEitherSeparator()
    {
        $exclusions = eZAutoloadGenerator::testsExclusions( eZAutoloadGenerator::pathExpression( 'D:\a\xne\site\extension\ezmbpaex' ) );
        $excluded = function ( $path ) use ( $exclusions ) {
            foreach ( $exclusions as $expression )
            {
                $result = preg_match( $expression, $path );
                $this->assertNotFalse( $result, "$expression is a valid expression" );
                if ( $result )
                    return true;
            }
            return false;
        };
        foreach ( array( 'D:\a\xne\site\extension\ezmbpaex\tests',
                         'D:\a\xne\site\extension\ezmbpaex\tests\ezmbpaexforgotpasswordviewtest.php',
                         'd:\a\xne\site\extension\ezmbpaex\tests\ezmbpaexforgotpasswordviewtest.php',
                         'D:/a/xne/site/extension/ezmbpaex/tests/ezmbpaexforgotpasswordviewtest.php',
                         'D:\a\xne\site\extension\ezmbpaex/tests\unit\FooTest.php',
                         'D:\a\xne\site\extension\ezmbpaex\vendor\acme\tool\tests\ToolTest.php',
                         'D:\a\xne\site\extension\ezmbpaex\vendor\acme\tool\Tests\Fixtures\Fixture.php' ) as $path )
        {
            $this->assertTrue( $excluded( $path ), "$path is left out" );
        }
        foreach ( array( 'D:\a\xne\site\extension\ezmbpaex\classes\ezmbpaex.php',
                         'D:\a\xne\site\extension\ezmbpaex\tests_old\old.php',
                         'D:\a\xne\site\extension\ezmbpaex\testsuite\suite.php',
                         'D:\a\xne\site\extension\ezmbpaex\tests.php',
                         'D:\a\xne\site\extension\ezmbpaex\classes\tests\helper.php',
                         'D:\a\xne\site\extension\ezmbpaex2\tests\other.php',
                         'D:\a\xne\site\extension\ezmbpaex\vendor\tests\x\y.php' ) as $path )
        {
            $this->assertFalse( $excluded( $path ), "$path stays in" );
        }
    }

    /** The files the autoloader passes over in an array generated before the tests/ exclusions held on Windows (#377). */
    public function testExtensionTestsPathsAreRecognised()
    {
        foreach ( array( 'extension/ezmbpaex/tests/ezmbpaexforgotpasswordviewtest.php', 'extension\ezmbpaex\tests\ezmbpaexforgotpasswordviewtest.php',
                         'extension/foo/tests/unit/FooTest.php', 'extension/foo/vendor/acme/tool/Tests/Fixture.php',
                         'extension/foo/vendor/acme/tool/tests/ToolTest.php' ) as $path )
        {
            $this->assertTrue( ezpAutoloader::isExtensionTestsPath( $path ), $path );
        }
        foreach ( array( 'extension/foo/classes/foo.php', 'extension/foo/tests_old/old.php', 'extension/foo/testsuite/suite.php',
                         'extension/foo/classes/tests/helper.php', 'extension/foo/vendor/tests/x/y.php', 'kernel/classes/expdemomode.php',
                         'tests/toolkit/ezpliveinstallation.php', 'extension/foo/tests.php' ) as $path )
        {
            $this->assertFalse( ezpAutoloader::isExtensionTestsPath( $path ), $path );
        }
    }

    /**
     * A stale extension array that names a file in an extension's tests/ (#377): outside the tests autoload the entry
     * is passed over, the kernel's class wins, and a class only the stale entry names is not loaded at all.
     */
    public function testAStaleExtensionArrayEntryInTestsIsPassedOver()
    {
        $state = Closure::bind( function ( $set = null ) {
            $old = array( self::$ezpClasses, self::$ezpKernelClasses, self::$ezpTestsEnabled );
            if ( $set !== null )
                list( self::$ezpClasses, self::$ezpKernelClasses, self::$ezpTestsEnabled ) = $set;
            return $old;
        }, null, 'ezpAutoloader' );
        $p = 'wp377Stale' . getmypid() . mt_rand( 1000, 9999 );
        $kernelFile = "$this->dir/$this->name/kernel.php";
        $this->file( 'kernel.php', "<?php\nclass {$p}Kernel {}\n" );
        $saved = $state();
        try
        {
            $state( array( array( "{$p}Kernel" => "extension/{$p}/tests/stand-in.php", "{$p}Only" => "extension/{$p}/tests/only.php" ),
                           array( "{$p}Kernel" => $kernelFile ), false ) );
            ezpAutoloader::autoload( "{$p}Only" );
            $this->assertFalse( class_exists( "{$p}Only", false ), 'a class only a stale tests entry names is not loaded' );
            ezpAutoloader::autoload( "{$p}Kernel" );
            $this->assertTrue( class_exists( "{$p}Kernel", false ), "the kernel's class is loaded instead of the stale tests entry" );
        }
        finally
        {
            $state( $saved );
        }
    }

    public function testPathExpressionQuotesThePathAndAcceptsEitherSeparator()
    {
        $expression = '@^' . eZAutoloadGenerator::pathExpression( 'C:\inetpub\www (1)\site+x\\' ) . '$@';
        $this->assertSame( 1, preg_match( $expression, 'C:\inetpub\www (1)\site+x' ) );
        $this->assertSame( 1, preg_match( $expression, 'c:/inetpub/www (1)/site+x' ) );
        $this->assertSame( 0, preg_match( $expression, 'C:\inetpub\www 1\site+x' ) );
        $expression = '@^' . eZAutoloadGenerator::pathExpression( '/var/www/site' ) . '@';
        $this->assertSame( 1, preg_match( $expression, '/var/www/site/extension' ) );
        $this->assertSame( 1, preg_match( $expression, '\var\www\site' ) );
        $this->assertSame( 0, preg_match( $expression, '/var/www-site' ) );
    }

    public function testTestsClassMapReadsATestsDirectoryWithoutWriting()
    {
        $p = $this->name;
        $this->file( 'tests/bootstrap.php', "<?php\nclass eZDB {}\nclass {$p}Fixture {}\n" );
        $this->file( 'tests/unit/ns.php', "<?php\nnamespace K1\\{$p};\nclass MockServer {}\n" );
        $this->file( 'tests/templates/skip.php', "<?php\nclass {$p}InTemplates {}\n" );
        $tests = realpath( "$this->dir/$p/tests" );
        $map = eZAutoloadGenerator::testsClassMap( "$this->dir/$p/tests" );
        $this->assertSame( array( "K1\\{$p}\\MockServer" => "$tests/unit/ns.php", "{$p}Fixture" => "$tests/bootstrap.php" ), $map,
                           'real paths, one backslash, no kernel class (eZDB), the directories always skipped left out' );
        $this->assertSame( array(), eZAutoloadGenerator::testsClassMap( "$this->dir/$p/nothing" ) );
        $this->assertFalse( is_dir( "$this->dir/$p/tests/autoload" ) );
    }

    /**
     * The test array (ezp_tests.php) is merged before the extension array and read before Composer's autoloader. A
     * PHPStan stub file in an extension's tests/ (7x SQLI Import 2.0.0: a hollow ezcBaseOptions, eZPersistentObject,
     * expDataTableCatalogue ...) got its non-kernel classes mapped, and the first test that autoloaded ezcBaseOptions
     * loaded the hollow one: "Class ezpExtensionOptions contains 4 abstract methods".
     */
    public function testTheTestArrayTakesNoStandInFileAndNoRuntimeClass()
    {
        $p = $this->name;
        $base = "$this->dir/$p/tests";
        $this->file( 'tests/phpstan-stubs.php', "<?php\nclass eZPersistentObject { }\nabstract class ezcBaseOptions implements ArrayAccess { }\nclass {$p}Hollow { }\n" );
        $this->file( 'tests/composer-only.php', "<?php\nclass ezcBaseFile { }\nclass {$p}WithComposerStandIn { }\n" );
        $this->file( 'tests/braced.php', "<?php\nnamespace {\n    class eZINI { }\n    class {$p}Braced { }\n}\n" );
        $this->file( 'tests/guarded.php', "<?php\nif ( !class_exists( 'eZDB' ) )\n{\n    class eZDB { }\n}\nif ( !class_exists( 'ezcBaseStruct' ) ) { class ezcBaseStruct { } }\n"
                                         . "class {$p}Guarded { function f( \$x ) { return \"{\$x} \${x}\"; } }\n" );
        $this->file( 'tests/extension.php', "<?php\nclass {$p}RuntimeExtension { }\nclass {$p}Beside { }\n" );
        $this->file( 'tests/unit/ns.php', "<?php\nnamespace K1\\{$p};\nclass MockServer { }\n" );
        $files = array( "$base/phpstan-stubs.php", "$base/composer-only.php", "$base/braced.php", "$base/guarded.php",
                        "$base/extension.php", "$base/unit/ns.php" );

        $generator = $this->generator();
        $generator->useExtensionClasses( array( "{$p}RuntimeExtension" => "extension/$p/classes/runtime.php" ) );
        $classes = $generator->classes( $files, eZAutoloadGenerator::MODE_TESTS );
        $this->assertSame( array( "K1\\\\{$p}\\\\MockServer" => "$base/unit/ns.php", "{$p}Guarded" => "$base/guarded.php" ), $classes,
                           'no class of a file declaring a kernel, Composer or extension class outright; guarded stand-ins'
                           . ' do not count, and the guarded Composer class itself is not taken' );

        // the tests directory of one extension, for its own suite: only the classes themselves are refused
        $map = eZAutoloadGenerator::testsClassMap( $base );
        $this->assertArrayHasKey( "{$p}Hollow", $map );
        $this->assertArrayNotHasKey( 'ezcBaseOptions', $map );
        $this->assertArrayNotHasKey( 'ezcBaseFile', $map );
    }

    public function testTheTestsAutoloadFindsTheClassesOfATestsDirectory()
    {
        $p = $this->name;
        $this->file( 'tests/support/helper.php', "<?php\nclass {$p}TestHelper { const OK = 1; }\n" );
        $this->file( 'tests/unit/bar_test.php', "<?php\nreturn 1;\n" );
        $this->assertFalse( class_exists( "{$p}TestHelper" ), 'not in the runtime arrays' );
        $tests = ezpAutoloader::enableTestsFor( "$this->dir/$p/tests/unit/bar_test.php" );
        $this->assertSame( realpath( "$this->dir/$p/tests" ), $tests );
        $this->assertSame( 1, ezpAutoloader::testsDirectories()[$tests] );
        $this->assertTrue( class_exists( "{$p}TestHelper" ) );
        $this->assertSame( 0, ezpAutoloader::enableTests( "$this->dir/$p/tests" ), 'read once' );
        $this->assertNull( ezpAutoloader::enableTestsFor( "$this->dir/$p/tests.php" ) );
        $this->assertNull( ezpAutoloader::enableTestsFor( 'kernel/private/classes/ezautoloadgenerator.php' ) );
    }

    public function testExtensionGivenByAnAbsolutePath()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $this->file( 'old/skip.php', "<?php\nclass {$p}Old {}\n" );
        list( , $entries ) = $this->generated( array( 'basePath' => getcwd() . "/$this->dir/$this->name", 'excludeDirs' => array( 'old' ) ) );
        $this->assertSame( array( "{$p}Keep" => 'classes/keep.php' ), $entries );
    }

    public function testFileIsWrittenToTheOutputDirectory()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $out = "$this->dir/out/nested";
        $generator = $this->generator( array( 'writeFiles' => true, 'outputDir' => $out . '/' ) );
        $generator->buildAutoloadArrays();
        $file = "$out/{$this->name}_autoload.php";
        $this->assertFileExists( $file );
        $this->assertSame( array( "{$p}Keep" => 'classes/keep.php' ), include $file );
        $generator->printAutoloadArray( eZAutoloadGenerator::MODE_SINGLE_EXTENSION );
        $generator->printAutoloadArray( eZAutoloadGenerator::MODE_TESTS );
        $messages = $generator->getMessages();
        $this->assertStringStartsWith( "<?php\n", end( $messages ) );
        $this->assertStringContainsString( "\nreturn array(\n      '{$p}Keep' => 'classes/keep.php',\n    );\n", end( $messages ) );
    }

    public function testVersionedAutoloadFileIsWrittenAs0644()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        $out = "$this->dir/out";
        $file = "$out/{$this->name}_autoload.php";
        mkdir( $out, 0755, true );
        file_put_contents( $file, '<?php return array();' );
        chmod( $file, 0777 );
        $generator = $this->generator( array( 'writeFiles' => true, 'outputDir' => $out ) );
        $generator->buildAutoloadArrays();
        clearstatcache();
        $this->assertSame( sprintf( '%o', eZFile::fileMode( 0644 ) ), sprintf( '%o', fileperms( $file ) & 0777 ) );
    }

    public function testEntriesAreInByteOrderOfTheClassNames()
    {
        $p = $this->name;
        $this->file( 'classes/b.php', "<?php\nclass {$p}Explovestack {}\nclass {$p}Exploremipsumfill {}\nclass {$p}explain {}\nclass {$p}Ex10 {}\nclass {$p}Ex9 {}\n" );
        list( , $entries ) = $this->generated();
        $this->assertSame( array( "{$p}Ex10", "{$p}Ex9", "{$p}Exploremipsumfill", "{$p}Explovestack", "{$p}explain" ),
                           array_keys( $entries ) );
    }

    public function testOutputDirThatIsAFileIsRefused()
    {
        $p = $this->name;
        $this->file( 'classes/keep.php', "<?php\nclass {$p}Keep {}\n" );
        file_put_contents( "$this->dir/afile", 'x' );
        $generator = $this->generator( array( 'writeFiles' => true, 'outputDir' => "$this->dir/afile" ) );
        $this->expectException( Exception::class );
        $this->expectExceptionMessage( "Specified target: $this->dir/afile is not a directory." );
        $generator->buildAutoloadArrays();
    }

    // ---------------------------------------------------------------- duplicates across extensions

    public function testExtensionPackagesAreOrderedActiveFirstThenByName()
    {
        $packages = array( 'zeta' => '/x/zeta', 'Beta' => '/x/Beta', 'alpha' => '/x/alpha', 'mid' => '/x/mid' );
        $this->assertSame( array( 'Beta', 'alpha', 'mid', 'zeta' ), array_keys( eZAutoloadGenerator::orderExtensionPackages( $packages, array() ) ),
                           'byte order: the same in every copy of the tree, whatever order the directory lists them in' );
        $this->assertSame( array( 'zeta', 'mid', 'Beta', 'alpha' ),
                           array_keys( eZAutoloadGenerator::orderExtensionPackages( $packages, array( 'zeta', 'notthere', 'mid', 'zeta' ) ) ),
                           'active ones first in ActiveExtensions order; a name without a package and a repeated one are ignored' );
    }

    /**
     * Two extensions declaring the same class: the arrays named whichever the file system listed first, so two
     * copies of one tree could load different files. Now the active extension wins (in ActiveExtensions order),
     * else the first by name, and one warning lists every duplicate with the file kept.
     */
    public function testADuplicateClassResolvesTheSameWayInEveryCopyAndIsListed()
    {
        $p = $this->name;
        foreach ( array( 'zeta', 'alpha', 'mid' ) as $ext )
            $this->file( "extension/$ext/classes/dup.php", "<?php\nclass {$p}Dup {}\nclass {$p}Own{$ext} {}\n" );
        $this->file( 'extension/zeta/classes/kerneloverride/ezini.php', "<?php\nclass eZINI {}\n" );
        $this->file( 'extension/alpha/classes/kerneloverride/ezini.php', "<?php\nclass eZINI {}\n" );
        $cases = array(
            array( array(), 'alpha' ),
            array( array( 'zeta' ), 'zeta' ),
            array( array( 'mid', 'zeta' ), 'mid' ),
        );
        $cwd = getcwd();
        foreach ( $cases as $case )
        {
            list( $active, $winner ) = $case;
            foreach ( array( eZAutoloadGenerator::MODE_EXTENSION, eZAutoloadGenerator::MODE_KERNEL_OVERRIDE ) as $mode )
            {
                // the kernel array is read from the installation root when the generator is made
                $generator = $this->generator( array( 'basePath' => realpath( "$this->dir/$p" ) ) );
                $generator->setMode( $mode );
                $generator->roots = array( 'extension' );
                $generator->active = $active;
                chdir( "$this->dir/$p" );
                try
                {
                    $files = $generator->files()[$mode];
                    $classes = $generator->classes( $files, $mode );
                }
                finally
                {
                    chdir( $cwd );
                }
                $summary = $generator->duplicatesWarning( $mode );
                if ( $mode === eZAutoloadGenerator::MODE_EXTENSION )
                {
                    $this->assertSame( "extension/$winner/classes/dup.php", $classes["{$p}Dup"], 'active: ' . implode( ',', $active ) );
                    $this->assertArrayHasKey( "{$p}Ownmid", $classes );
                    $others = array_values( array_diff( array( 'alpha', 'mid', 'zeta' ), array( $winner ) ) );
                    if ( $active === array() )
                    {
                        $this->assertSame( array( 'extension/alpha/classes/dup.php', 'extension/mid/classes/dup.php', 'extension/zeta/classes/dup.php' ),
                                           array_values( preg_grep( '#/dup\.php$#', $files ) ), 'packages walked by name' );
                    }
                    $this->assertStringContainsString( '1 class name(s) declared more than once in the ezp_extension.php array', (string)$summary );
                    $this->assertStringContainsString( "  {$p}Dup: kept extension/$winner/classes/dup.php; left out ", (string)$summary );
                    foreach ( $others as $other )
                        $this->assertStringContainsString( "extension/$other/classes/dup.php", (string)$summary );
                    $this->assertSame( $summary, $generator->getWarnings()[count( $generator->getWarnings() ) - 1], 'reported as the last warning' );
                }
                else if ( $active === array() )
                {
                    // no active extension: the override scan walks none (never every folder)
                    $this->assertSame( array(), $classes );
                    $this->assertSame( array(), $files );
                }
                else
                {
                    // mid has no override: the next active one; an inactive extension's copy is never taken
                    $this->assertSame( array( 'eZINI' => "extension/zeta/classes/kerneloverride/ezini.php" ), $classes );
                    if ( $active === array( 'mid', 'zeta' ) )
                    {
                        // two active extensions declare {$p}Dup: the first registered (mid) wins, resolved by the
                        // extension array, and zeta's copy is skipped with a notice
                        $state = $generator->overrideState();
                        $this->assertSame( 'extension', $state['overrides']["{$p}Dup"]['kind'] );
                        $this->assertSame( "extension/mid/classes/dup.php", $state['overrides']["{$p}Dup"]['file'] );
                        $this->assertStringContainsString( "  {$p}Dup: kept extension/mid/classes/dup.php; left out extension/zeta/classes/dup.php", (string)$summary );
                    }
                    else
                    {
                        $this->assertNull( $summary, 'one active copy of each class: nothing skipped' );
                    }
                }
            }
        }
    }

    public function testNoDuplicateSummaryForASingleExtensionOrWithoutDuplicates()
    {
        $p = $this->name;
        $this->file( 'classes/a.php', "<?php\nclass {$p}Twice {}\n" );
        $this->file( 'classes/b.php', "<?php\nclass {$p}Twice {}\n" );
        $generator = $this->generator();
        $generator->buildAutoloadArrays();
        $this->assertNull( $generator->duplicatesWarning( eZAutoloadGenerator::MODE_SINGLE_EXTENSION ), 'one extension: the per-class warning says it' );
        $this->assertNull( $generator->duplicatesWarning( eZAutoloadGenerator::MODE_EXTENSION ) );
    }
}

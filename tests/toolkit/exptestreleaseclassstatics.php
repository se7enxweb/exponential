<?php
/**
 * A PHPUnit extension (phpunit.xml <extensions>) that gives back the memory a test class keeps in its own static
 * properties once the class has finished.
 *
 * PHPUnit never resets static state: a fixture a class builds in setUpBeforeClass() and keeps in a static property
 * (a search index of 7,000 pages, a survey of every registry, a parsed tree of files) stays in memory for the rest of
 * the run, after the class is long done. Over the 31,000 tests of the full run that brought the suite close to its
 * memory limit of 1 GB. After each test class, every static property declared in that class goes back to the value
 * it is declared with (null for most), after the class's own tearDownAfterClass(). Nothing else is touched: static
 * state of the kernel and of other classes, a property without a declared value (a typed property without a
 * default), and properties of classes a test class extends.
 *
 * Works with PHPUnit 10 to 13 (the extension and event interfaces of PHPUnit 10).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */
class expTestReleaseClassStatics implements PHPUnit\Runner\Extension\Extension
{
    public function bootstrap( PHPUnit\TextUI\Configuration\Configuration $configuration, PHPUnit\Runner\Extension\Facade $facade,
                               PHPUnit\Runner\Extension\ParameterCollection $parameters ): void
    {
        $facade->registerSubscriber( new expTestReleaseClassStaticsSubscriber() );
        $facade->registerSubscriber( new expTestResetDegradedRenderSubscriber() );
    }

    /**
     * Sets every static property declared in a class back to its declared value.
     *
     * @param string $className
     * @return int the properties that held something else
     */
    public static function release( $className )
    {
        if ( !class_exists( $className, false ) )
            return 0;
        $released = 0;
        $class = new ReflectionClass( $className );
        foreach ( $class->getProperties( ReflectionProperty::IS_STATIC ) as $property )
        {
            if ( $property->getDeclaringClass()->getName() !== $class->getName() || !$property->hasDefaultValue() )
                continue;
            if ( PHP_VERSION_ID < 80100 ) $property->setAccessible( true );
            if ( !$property->isInitialized() )
                continue;
            $default = $property->getDefaultValue();
            if ( $property->getValue() === $default )
                continue;
            $property->setValue( null, $default );
            $released++;
        }
        return $released;
    }
}

/**
 * After a test class's suite has finished (and its tearDownAfterClass() has run), releases its static properties.
 */
class expTestReleaseClassStaticsSubscriber implements PHPUnit\Event\TestSuite\FinishedSubscriber
{
    public function notify( PHPUnit\Event\TestSuite\Finished $event ): void
    {
        $suite = $event->testSuite();
        if ( $suite->isForTestClass() && $suite instanceof PHPUnit\Event\TestSuite\TestSuiteForTestClass )
            expTestReleaseClassStatics::release( $suite->className() );
    }
}

/**
 * After each test: the database errors a test caused (on purpose, or a test without a database) are forgotten, as at
 * the start of a web request (expDegradedRender, reset hook 'degradedrender'). Otherwise every later test of the run
 * would render as if the database failed, and no cache would store anything.
 */
class expTestResetDegradedRenderSubscriber implements PHPUnit\Event\Test\FinishedSubscriber
{
    public function notify( PHPUnit\Event\Test\Finished $event ): void
    {
        if ( class_exists( 'expDegradedRender', false ) )
            expDegradedRender::reset();
    }
}


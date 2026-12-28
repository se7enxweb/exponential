<?php
/**
 * A cache directory for one test. Adding a content language expires the content cache as of now, and stored expiry
 * times only ever grow: in the common directory a later test would find its cache files expired.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
trait expContentLanguageOwnCacheDirectory
{
    private function useOwnCacheDirectory()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'CacheDir', 'tmp/language-test-' . getmypid() );
        eZExpiryHandler::resetForCurrentCacheDirectory();
        eZContentLanguage::expireCache();
    }

    private function removeOwnCacheDirectory()
    {
        eZContentLanguage::expireCache();
        $directory = eZSys::cacheDirectory();
        ezpINIHelper::restoreINISettings();
        eZExpiryHandler::resetForCurrentCacheDirectory();
        if ( strpos( $directory, 'language-test-' . getmypid() ) !== false )
            eZDir::recursiveDelete( $directory );
    }
}

<?php
/**
 * File containing the expExtraLanguageURLAlias class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The rows of exp_urlalias, the URL aliases in extra languages (expExtraLanguage).
 *
 * @package kernel
 */
class expExtraLanguageURLAlias
{
    /**
     * The length of the column action, which is indexed and so no long text as in ezurlalias_ml. In bytes: a database
     * may count them and not the characters.
     */
    const ACTION_LENGTH = 255;

    /**
     * Refuses an action that does not fit. A database without strict mode would cut it, and the URL would lead elsewhere.
     *
     * @param string $action for example eznode:123
     * @throws InvalidArgumentException
     * @return string the action
     */
    public static function checkedAction( $action )
    {
        $length = strlen( (string)$action );
        if ( $length > self::ACTION_LENGTH )
            throw new InvalidArgumentException( sprintf( 'The URL alias was not saved: its destination has %d bytes, in this language at most %d are possible: %s...',
                                                         $length, self::ACTION_LENGTH, mb_strcut( (string)$action, 0, 60, 'UTF-8' ) ) );
        return (string)$action;
    }
}

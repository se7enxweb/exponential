<?php
/**
 * File containing the expUpgradeStepExtraLanguageTables class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The tables of the languages beyond the 62 of ezcontent_language (expExtraLanguage): exp_language, and what exists in
 * them (exp_content_translation, exp_class_translation, exp_state_translation, exp_urlalias). They stay empty until
 * such languages are switched on; nothing existing changes. Created from share/db_schema.dba through the engine's
 * schema handler, so every engine gets them.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepExtraLanguageTables extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-extra-language-tables';
    }

    public function description()
    {
        return 'Languages beyond the 62 of ezcontent_language: exp_language and the four tables with what exists in them, all empty';
    }

    public function tables()
    {
        return array( 'exp_language', 'exp_content_translation', 'exp_class_translation', 'exp_state_translation', 'exp_urlalias' );
    }
}

?>

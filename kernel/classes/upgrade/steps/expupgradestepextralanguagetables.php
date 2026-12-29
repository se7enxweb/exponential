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
 * schema handler, so every engine gets them. The index exp_urlalias_text, which exp_urlalias had for a short time, is
 * removed again: the kernel does not have it, and the database comparison would name it forever.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepExtraLanguageTables extends expUpgradeSchemaStep
{
    const FORMER_INDEX = 'exp_urlalias_text';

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

    public function detect( expUpgradeContext $context )
    {
        $effect = parent::detect( $context );
        if ( $effect['effect'] === self::PRESENT && $this->hasFormerIndex( $context ) )
            return self::effect( self::MISSING, 'to be removed: the index ' . self::FORMER_INDEX . ' of exp_urlalias' );
        return $effect;
    }

    public function plan( expUpgradeContext $context )
    {
        $lines = parent::plan( $context );
        if ( $this->hasFormerIndex( $context ) )
            $lines[] = 'remove the index ' . self::FORMER_INDEX . ' of exp_urlalias: ' . trim( self::removalSql( $context ) );
        return $lines;
    }

    public function apply( expUpgradeContext $context )
    {
        $done = parent::apply( $context );
        if ( $this->hasFormerIndex( $context ) )
        {
            expUpgradeCatalog::execute( $context->db(), self::removalSql( $context ) );
            $done[] = 'removed the index ' . self::FORMER_INDEX . ' of exp_urlalias';
        }
        return $done;
    }

    /** @return bool false also where the catalog of the engine is not read (MongoDB) */
    private function hasFormerIndex( expUpgradeContext $context )
    {
        $indexes = expUpgradeCatalog::indexes( $context->db(), 'exp_urlalias' );
        return $indexes && isset( array_change_key_case( $indexes, CASE_LOWER )[self::FORMER_INDEX] );
    }

    private static function removalSql( expUpgradeContext $context )
    {
        return ( $context->engine() === 'mysql' ? 'ALTER TABLE exp_urlalias DROP INDEX ' : 'DROP INDEX ' ) . self::FORMER_INDEX . ";\n";
    }
}

?>

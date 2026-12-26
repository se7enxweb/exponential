<?php
/**
 * File containing the expI18nDraftEngine interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A machine translation engine of ./console exp:i18n:draft (expI18nDraft). It receives the worklist of one locale
 * (expI18nDraft::worklist(): language, rules, the glossary terms that appear, the strings) and returns a draft for
 * each string; the drafts are checked by expI18nDraft::problems() before anything is written, so an engine does not
 * need to check them itself. Built in: expI18nDraftEngineExpai. Another: i18n.ini [TranslationDraftSettings]
 * EngineClass=<class implementing this interface> (its constructor receives the settings of that group).
 */
interface expI18nDraftEngine
{
    /**
     * @return bool can it translate now (configured, its dependencies installed)
     */
    public function ready();

    /**
     * @return string what it is, for the output (expai: anthropic claude-...)
     */
    public function describe();

    /**
     * @param array $worklist expI18nDraft::worklist() of one locale, with at most BatchSize strings
     * @param array $feedback index of a string => problems of its earlier draft (a second try), may be empty
     * @return array index of a string in $worklist['strings'] => translation (missing indexes count as not translated)
     * @throws RuntimeException when the engine fails as a whole
     */
    public function translate( array $worklist, array $feedback = array() );
}

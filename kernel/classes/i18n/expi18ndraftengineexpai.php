<?php
/**
 * File containing the expI18nDraftEngineExpai class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The machine translation engine of ./console exp:i18n:draft that uses the model provider of Exponential
 * Intelligence (the expai extension: expai.ini, the provider and its key are set up there). Without expai, or
 * without a configured provider, it is not ready and the command says so; the worklists can still be exported and
 * translated elsewhere.
 *
 * The strings go to the model as a numbered JSON list with the language, the rules of TRANSLATING.md and the
 * glossary terms that appear in them; the answer is a JSON object { "1": "...", ... }. Nothing is logged in expai's
 * usage log (this is a command, not a user's request).
 */
class expI18nDraftEngineExpai implements expI18nDraftEngine
{
    /** @var array i18n.ini [TranslationDraftSettings] */
    protected $settings;
    /** @var object|null the expai provider */
    protected $provider;
    /** @var string why it is not ready */
    protected $reason = '';

    /**
     * @param array $settings Model (an expai model alias, empty for expai's default), MaxTokens
     * @param object|null $provider an expAiProvider to use instead of expai's (tests)
     */
    public function __construct( array $settings = array(), $provider = null )
    {
        $this->settings = $settings;
        $this->provider = $provider;
    }

    public function ready()
    {
        if ( $this->provider !== null )
            return true;
        if ( !class_exists( 'expAiProviderRegistry' ) )
        {
            $this->reason = 'the expai extension is not active';
            return false;
        }
        try
        {
            $this->provider = expAiProviderRegistry::instance()->providerFor( isset( $this->settings['Model'] ) ? (string) $this->settings['Model'] : '' );
        }
        catch ( Exception $e )
        {
            $this->reason = 'expai has no usable model: ' . $e->getMessage() . ( method_exists( $e, 'detail' ) && $e->detail() !== '' ? ' (' . $e->detail() . ')' : '' );
            return false;
        }
        return true;
    }

    public function describe()
    {
        if ( $this->provider === null )
            return 'expai (not ready: ' . $this->reason . ')';
        return 'expai ' . $this->provider->providerId() . ' ' . $this->provider->modelName();
    }

    /**
     * The instructions for the model.
     *
     * @param array $worklist
     * @return string
     */
    public static function system( array $worklist )
    {
        $lines = array(
            'You translate user interface strings of Exponential, a content management system, from English into ' .
            $worklist['language'] . ' (' . $worklist['native_name'] . ', locale ' . $worklist['locale'] . ').',
            'Rules:',
            '- Keep every placeholder exactly as in the source (%1, %name, %count%): same spelling, same number; nothing glued to it.',
            '- Keep HTML tags and entities exactly (<b>, <a href="...">, &nbsp;); translate only the text between them.',
            '- Keep leading and trailing whitespace, line breaks and final punctuation as in the source.',
            '- Never translate product names, formats, file names, settings, code, or text in backticks or quotes that is code.',
            '- Labels, buttons and titles stay short; help texts are full sentences in the formal register usual for software in this language.',
            '- The context (a path) and the comment tell what a string is; use them to choose the meaning.',
            '- Answer with one JSON object and nothing else: the number of each string as the key, its translation as a plain string (not an object) as the value.',
        );
        if ( !empty( $worklist['glossary']['keep'] ) )
            $lines[] = 'Never translate these terms; write them exactly so: ' . implode( ', ', $worklist['glossary']['keep'] ) . '.';
        if ( !empty( $worklist['glossary']['terms'] ) )
        {
            $lines[] = 'Glossary (binding; English => ' . $worklist['language'] . ' or a note):';
            foreach ( $worklist['glossary']['terms'] as $term => $value )
                $lines[] = '- ' . $term . ' => ' . $value;
        }
        return implode( "\n", $lines );
    }

    public function translate( array $worklist, array $feedback = array() )
    {
        if ( !$this->ready() )
            throw new RuntimeException( $this->describe() );
        $items = array();
        foreach ( $worklist['strings'] as $i => $row )
        {
            if ( $feedback && !isset( $feedback[$i] ) )
                continue;
            $item = array( 'source' => $row['source'], 'context' => $row['context'] );
            if ( $row['comment'] !== '' )
                $item['comment'] = $row['comment'];
            if ( isset( $feedback[$i] ) )
                $item['fix'] = 'An earlier translation broke these rules: ' . implode( '; ', $feedback[$i] );
            $items[(string) ( $i + 1 )] = $item;
        }
        if ( !$items )
            return array();
        $request = array(
            'system' => self::system( $worklist ),
            'messages' => array( array( 'role' => 'user', 'content' => json_encode( $items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) ) ),
            'max_tokens' => isset( $this->settings['MaxTokens'] ) && (int) $this->settings['MaxTokens'] > 0 ? (int) $this->settings['MaxTokens'] : 16000,
        );
        try
        {
            $answer = $this->provider->send( $request );
        }
        catch ( Exception $e )
        {
            throw new RuntimeException( 'expai: ' . $e->getMessage() . ( method_exists( $e, 'detail' ) && $e->detail() !== '' ? ' (' . $e->detail() . ')' : '' ) );
        }
        $text = '';
        foreach ( isset( $answer['content'] ) && is_array( $answer['content'] ) ? $answer['content'] : array() as $block )
        {
            if ( isset( $block['type'], $block['text'] ) && $block['type'] === 'text' )
                $text .= $block['text'];
        }
        return self::parse( $text, count( $worklist['strings'] ) );
    }

    /**
     * The translations of an answer: the first JSON object in it, keys 1..n.
     *
     * @param string $text
     * @param int $count
     * @return array index => translation
     */
    public static function parse( $text, $count )
    {
        $start = strpos( $text, '{' );
        $end = strrpos( $text, '}' );
        if ( $start === false || $end === false || $end < $start )
            return array();
        $data = json_decode( substr( $text, $start, $end - $start + 1 ), true );
        $out = array();
        foreach ( is_array( $data ) ? $data : array() as $key => $value )
        {
            $n = (int) $key;
            // Some answers repeat the shape of the question: { "1": { "source": "...", "translation": "..." } }
            if ( is_array( $value ) && isset( $value['translation'] ) )
                $value = $value['translation'];
            if ( (string) $n === (string) $key && $n >= 1 && $n <= $count && is_string( $value ) )
                $out[$n - 1] = $value;
        }
        return $out;
    }
}

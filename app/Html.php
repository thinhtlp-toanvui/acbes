<?php

namespace App;

use HTMLPurifier;
use HTMLPurifier_Config;

/** Cleans and prepares rich text written in the editor. */
final class Html
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(string $html): string
    {
        if (!self::$purifier) {
            $c = HTMLPurifier_Config::createDefault();
            $cache = ROOT_DIR . '/storage/cache';
            is_writable($cache) ? $c->set('Cache.SerializerPath', $cache) : $c->set('Cache.DefinitionImpl', null);
            $c->set('HTML.Doctype', 'HTML 4.01 Transitional');
            $c->set('Attr.EnableID', true);
            $c->set('Attr.AllowedFrameTargets', ['_blank']);
            $c->set('HTML.SafeIframe', true);
            $c->set('URI.SafeIframeRegexp', '%^https://(www\.youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/|www\.google\.com/maps/embed)%');
            $c->set('CSS.AllowedProperties', ['text-align', 'width', 'height', 'float', 'margin-left', 'margin-right', 'padding-left', 'text-decoration', 'color', 'background-color', 'vertical-align']);
            $c->set('AutoFormat.RemoveEmpty', false);
            self::$purifier = new HTMLPurifier($c);
        }
        return trim(self::$purifier->purify($html));
    }

    /** Editor to database: drop the sub-folder prefix so content survives a move. */
    public static function store(string $html): string
    {
        $html = self::clean($html);
        $base = base_path();
        return $base === '' ? $html : preg_replace('~\b(href|src)="' . preg_quote($base, '~') . '/~', '$1="/', $html);
    }

    /** Database to browser: put the prefix back on root-relative links. */
    public static function show(string $html): string
    {
        $base = base_path();
        return $base === '' ? $html : preg_replace('~\b(href|src)="/(?!/)~', '$1="' . $base . '/', $html);
    }

    /**
     * Page body ready for output, with ids on its h2 headings.
     * @return array{0: string, 1: array<string, string>} body, [id => heading]
     */
    public static function page(string $html): array
    {
        $toc = [];
        $html = preg_replace_callback('~<h2([^>]*)>(.*?)</h2>~is', static function ($m) use (&$toc) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
            if ($text === '') {
                return '';
            }
            if (preg_match('/\bid="([^"]+)"/', $m[1], $id)) {
                $toc[$id[1]] = $text;
                return $m[0];
            }
            $id = $base = slugify($text) ?: 'section';
            for ($n = 2; isset($toc[$id]); $n++) {
                $id = "$base-$n";
            }
            $toc[$id] = $text;
            return "<h2 id=\"$id\"{$m[1]}>{$m[2]}</h2>";
        }, self::show($html));
        $html = preg_replace('~<table\b.*?</table>~is', '<div class="table-scroll" tabindex="0">$0</div>', $html);
        return [$html, $toc];
    }

    /** Raises the letters in 1st, 2nd, 9th... in visible text. Tags, attributes and form text are left alone. */
    public static function ordinals(string $html): string
    {
        return preg_replace_callback(
            '~<(head|script|style|textarea|select|svg|sup)\b.*?</\1>|<[^>]*>|(?<![\w.@/])(\d{1,3})(st|nd|rd|th)(?![\w@/]|\.\w)~s',
            static fn(array $m) => isset($m[2]) && $m[2] !== '' ? "$m[2]<sup>$m[3]</sup>" : $m[0],
            $html
        ) ?? $html;
    }
}

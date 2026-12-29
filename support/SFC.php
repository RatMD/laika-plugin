<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use Ini;
use Illuminate\Support\Traits\Macroable;

class SFC
{
    use Macroable;

    /**
     * TWIF SFC Header
     */
    private const string TWIG_HEAD = '~<head\s+lang\s*=\s*["\']twig["\']\s*>(.*?)</head\s*>~s';

    /**
     * Extract a matching section from Vue source.
     * @param string $src
     * @param string $tag
     * @return array
     */
    static public function extractTag(string $src, string $tag): array
    {
        $pattern = sprintf('/<%s\b[^>]*>(.*?)<\/%s>/si', preg_quote($tag, '/'), preg_quote($tag, '/'));
        if (!preg_match($pattern, $src, $m, PREG_OFFSET_CAPTURE)) {
            return [null, $src];
        }

        $inner = $m[1][0];
        $remainder = preg_replace($pattern, '', $src, 1) ?? $src;

        return [$inner, $remainder];
    }

    /**
     * Read the first matching Vue section.
     * @param string $src
     * @param string $tag
     * @return null|string
     */
    static public function extractFirstTag(string $src, string $tag): ?string
    {
        $escapedTag = preg_quote($tag, '/');
        $openingPattern = sprintf('/<%s\b[^>]*>/i', $escapedTag);

        if (!preg_match($openingPattern, $src, $opening, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $contentOffset = $opening[0][1] + strlen($opening[0][0]);
        $tagPattern = sprintf('/<\/?%s\b[^>]*>/i', $escapedTag);

        if (!preg_match_all(
            $tagPattern,
            $src,
            $matches,
            PREG_OFFSET_CAPTURE,
            $contentOffset
        )) {
            return null;
        }

        $depth = 1;

        foreach ($matches[0] as [$matchedTag, $tagOffset]) {
            if (str_starts_with($matchedTag, '</')) {
                $depth--;

                if ($depth === 0) {
                    return substr($src, $contentOffset, $tagOffset - $contentOffset);
                }

                continue;
            }

            if (!str_ends_with(rtrim($matchedTag), '/>')) {
                $depth++;
            }
        }

        return null;
    }

    /**
     * Read all matching Vue sections.
     * @param string $src
     * @param string $tag
     * @return array
     */
    static public function extractAllTags(string $src, string $tag): array
    {
        $pattern = sprintf('/<%s\b[^>]*>(.*?)<\/%s>/si', preg_quote($tag, '/'), preg_quote($tag, '/'));
        if (!preg_match_all($pattern, $src, $m)) {
            return [];
        }
        return $m[1] ?? [];
    }

    /**
     * Read the first script setup block.
     * @param string $src
     * @return null|string
     */
    static public function extractFirstScriptSetup(string $src): ?string
    {
        // Matches <script setup ...>...</script> and <script ... setup ...>...</script>
        $pattern = '/<script\b(?=[^>]*\bsetup\b)[^>]*>(.*?)<\/script>/si';
        return preg_match($pattern, $src, $m) ? $m[1] : null;
    }

    /**
     * Parse Vue source into editable template sections.
     * @param string $content
     * @return array
     */
    static public function hydrate(string $content): array
    {
        [$octoberIni, $withoutOctober] = SFC::extractTag($content, 'october');
        [$php, $withoutServerBlocks] = SFC::extractTag($withoutOctober, 'php');

        // A Vue <Head> in the template remains a client component.
        $pattern = self::TWIG_HEAD;
        preg_match($pattern, $withoutServerBlocks, $head);
        $withoutServerBlocks = preg_replace($pattern, '', $withoutServerBlocks, 1);

        // <october> settings
        $settings = [];
        if ($octoberIni !== null && trim($octoberIni) !== '') {
            $settings = Ini::parse($octoberIni);
        }

        // extract tags
        $template = SFC::extractFirstTag($withoutServerBlocks, 'template') ?? '';
        $script = SFC::extractFirstScriptSetup($withoutServerBlocks) ?? '';
        $styles = SFC::extractAllTags($withoutServerBlocks, 'style');

        // build result
        $result = [
            '_indent_template'  => Indent::detect($template),
            '_indent_script'    => Indent::detect($script),
            '_indent_style'     => Indent::detect(implode("\n\n", $styles)),
            '_indent_php'       => Indent::detect($php ?? ''),
            '_october'          => $settings,
        ];
        if ($head) {
            $result['_twigHead'] = trim($head[1]);
        }
        $result['markup'] = Indent::strip($template, $result['_indent_template']);
        $result['setup'] = Indent::strip($script, $result['_indent_script']);
        $result['style'] = Indent::strip(implode("\n\n", array_map('trim', $styles)), $result['_indent_style']);
        $result['code'] = Indent::strip($php ?? '', $result['_indent_php']);
        return $result;
    }

    /**
     * Reject incomplete server blocks before they can disappear from the section view. 
     * @param string $source 
     * @return array 
     * @throws \ApplicationException 
     */
    static public function validateSource(string $source): array
    {
        foreach (['october', 'php'] as $tag) {
            $opens = preg_match_all("~<{$tag}\\b[^>]*>~i", $source);
            if ($opens > 1 || $opens !== preg_match_all("~</{$tag}>~i", $source)
                || ($opens && self::extractTag($source, $tag)[0] === null)) {
                throw new \ApplicationException("Expected one complete <{$tag}> block.");
            }
        }
        $heads = preg_match_all('~<head\s+lang\s*=\s*["\']twig["\']\s*>~', $source);
        if ($heads > 1 || $heads !== preg_match_all(self::TWIG_HEAD, $source)) {
            throw new \ApplicationException('Expected one complete Twig head block.');
        }
        if (preg_match('~<template\b~i', $source) && self::extractFirstTag($source, 'template') === null) {
            throw new \ApplicationException('Close the Vue template before switching views or saving.');
        }

        return self::hydrate($source);
    }

    /**
     * Merge inspector properties while preserving Laika fields unknown to October.
     * @param array $document 
     * @param array $settings 
     * @param array $original 
     * @return array 
     */
    static public function mergeSettings(array $document, array $settings, array $original): array
    {
        $october = $document['_october'] ?? $original['_october'] ?? [];
        if (!is_array($october)) {
            $october = [];
        }
        if (array_key_exists('components', $document)) {
            foreach ($october as $key => $value) {
                if ($key === 'resources' || !is_array($value)) {
                    continue;
                }
                if (isset($settings[$key]) && is_array($settings[$key])) {
                    $settings[$key] = array_replace($value, $settings[$key]);
                }
                unset($october[$key]);
            }
        }

        return array_replace($october, $settings);
    }

    /**
     * Keep raw mode subject to the same PHP and head checks as the section editor.
     * @param string $source 
     * @param string $code 
     * @param string $head 
     * @return string 
     * @throws \ApplicationException 
     */
    static public function checkedSource(string $source, string $code, string $head): string
    {
        $parsed = self::validateSource($source);
        if (trim($parsed['code']) !== trim($code) || ($parsed['_twigHead'] ?? '') !== trim($head)) {
            throw new \ApplicationException('The Vue source and its server sections are out of sync. Reopen the sections and retry.');
        }

        return $source;
    }

    /**
     * Patch only changed sections. Preserve comments, custom blocks, original attributes
     * and relative order, including a normal module script alongside script setup.
     * @param string $source 
     * @param array $original 
     * @param array $fields 
     * @return string 
     * @throws \ApplicationException 
     */
    static private function revise(string $source, array $original, array $fields): string
    {
        $blocks = [];
        $offset = 0;
        $pattern = '~<!--.*?-->(*SKIP)(*F)|<(october|php|head|template|script|style)\b([^>]*)>~s';
        while (preg_match($pattern, $source, $match, PREG_OFFSET_CAPTURE, $offset)) {
            [$open, $start] = $match[0];
            $tag = $match[1][0];

            $offset = $start + strlen($open);
            if (str_ends_with($open, '/>')) {
                continue;
            }
            $end = $offset;

            if ($tag === 'template') {
                $inner = self::extractFirstTag(substr($source, intval($start)), 'template');
                if ($inner === null) {
                    throw new \ApplicationException('Close the template in Vue Source.');
                }
                $end += strlen($inner);
            }
            if (!preg_match("~</{$tag}\\s*>~", $source, $close, PREG_OFFSET_CAPTURE, $end)) {
                throw new \ApplicationException("Close the {$tag} block in Vue Source.");
            }

            $offset = $close[0][1] + strlen($close[0][0]);
            if (($tag === 'script' && !preg_match('/\bsetup\b/', $open)) || ($tag === 'head' && !preg_match('~\blang\s*=\s*["\']twig["\']~', $open))) {
                continue;
            }

            $blocks[$tag][] = [$start, $offset - $start, $open];
        }

        $edits = [];
        $before = $after = [];
        foreach ($fields as $tag => [$field, $text, $defaultOpen]) {
            $previous = $tag === 'october' ? Ini::render($original['_october'] ?? []) : ($original[$field] ?? '');

            if (trim(str_replace("\r", '', $previous)) === trim(str_replace("\r", '', $text))) {
                continue;
            }

            if (count($blocks[$tag] ?? []) > 1) {
                throw new \ApplicationException("Edit multiple {$tag} blocks in Vue Source.");
            }

            [$start, $length, $open] = $blocks[$tag][0] ?? [null, 0, $defaultOpen];
            $indent = $original['_indent_'.$tag] ?? ($tag === 'template' ? '    ' : '');
            $body = Indent::apply($text, $indent);
            $replacement = trim($body) === '' && $tag !== 'template' ? '' : $open."\n".rtrim($body)."\n</{$tag}>";

            if ($start !== null) {
                $edits[$start] = [$length, $replacement];
            } elseif ($replacement !== '') {
                if (in_array($tag, ['october', 'php', 'head'], true)) {
                    $before[] = $replacement;
                } else {
                    $after[] = $replacement;
                }
            }
        }

        krsort($edits);
        foreach ($edits as $start => [$length, $replacement]) {
            $source = substr_replace($source, $replacement, $start, $length);
        }

        return implode("\n\n", [...$before, $source, ...$after]);
    }

    /**
     * Assemble Vue source from template sections.
     * @param array $result
     * @return string
     */
    static public function compile(array $result, string $source = '', array $original = []): string
    {
        $settings = $result['_october'] ?? [];
        if ($source !== '') {
            return self::revise($source, $original ?: self::hydrate($source), [
                'october' => ['_october', Ini::render($settings), '<october>'],
                'php' => ['code', $result['code'] ?? '', '<php>'],
                'head' => ['_twigHead', $result['_twigHead'] ?? '', '<head lang="twig">'],
                'template' => ['markup', $result['markup'] ?? '', '<template>'],
                'script' => ['setup', $result['setup'] ?? '', '<script lang="ts" setup>'],
                'style' => ['style', $result['style'] ?? '', '<style>'],
            ]);
        }

        $markup = Indent::apply(($result['markup'] ?? ''), ($result['_indent_template'] ?? '    '));
        $setup = Indent::apply(($result['setup'] ?? ''), ($result['_indent_script'] ?? ''));
        $style = Indent::apply(($result['style'] ?? ''), ($result['_indent_style'] ?? ''));
        $php = Indent::apply(($result['code'] ?? ''), ($result['_indent_php'] ?? ''));

        $parts = [];

        // <october> settings
        $ini = Ini::render($settings);
        if (trim($ini) !== '') {
            $parts[] = "<october>\n" . rtrim($ini) . "\n</october>";
        }

        // <php> server-side October page/layout code
        if (trim($php) !== '') {
            $parts[] = "<php>\n" . rtrim($php) . "\n</php>";
        }

        if (!empty($result['_twigHead'])) {
            $parts[] = "<head lang=\"twig\">\n" . $result['_twigHead'] . "\n</head>";
        }

        // <template> markup
        if (trim($markup) !== '') {
            $parts[] = "<template>\n" . rtrim($markup) . "\n</template>";
        } else {
            $parts[] = "<template>\n</template>";
        }

        // <script setup>
        if (trim($setup) !== '') {
            $parts[] = "<script lang=\"ts\" setup>\n" . rtrim($setup) . "\n</script>";
        } else {
            $parts[] = "<script lang=\"ts\" setup>\n</script>";
        }

        // <style>
        if (trim($style) !== '') {
            $parts[] = "<style>\n" . rtrim($style) . "\n</style>";
        }

        return implode("\n\n", $parts) . "\n";
    }
}

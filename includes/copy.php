<?php

declare(strict_types=1);

function parse_copy(string $text): array
{
    if ($text === '') {
        return [];
    }
    $blocks = [];
    $paragraph = [];
    $list = [];
    $flushParagraph = static function () use (&$paragraph, &$blocks): void {
        if (!$paragraph) {
            return;
        }
        $value = trim(implode(' ', $paragraph));
        $paragraph = [];
        if (preg_match('/^\*\*([^*]+)\*\*$/', $value, $pull)) {
            $line = trim($pull[1]);
            if (preg_match('/^\d+\./', $line)) {
                $blocks[] = ['type' => 'h', 'level' => 3, 'text' => $line];
            } else {
                $blocks[] = ['type' => 'pull', 'text' => $line];
            }
            return;
        }
        $blocks[] = ['type' => 'p', 'text' => $value];
    };
    $flushList = static function () use (&$list, &$blocks): void {
        if (!$list) {
            return;
        }
        $blocks[] = ['type' => 'ul', 'items' => $list];
        $list = [];
    };
    foreach (preg_split("/\n/", str_replace("\r\n", "\n", $text)) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '') {
            $flushParagraph();
            $flushList();
            continue;
        }
        if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $heading)) {
            $flushParagraph();
            $flushList();
            $blocks[] = ['type' => 'h', 'level' => strlen($heading[1]), 'text' => trim(str_replace('**', '', $heading[2]))];
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $item)) {
            $flushParagraph();
            $list[] = $item[1];
            continue;
        }
        $flushList();
        $paragraph[] = $trimmed;
    }
    $flushParagraph();
    $flushList();
    return $blocks;
}

function inline_html(string $text): string
{
    $safe = e($text);
    $safe = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $safe) ?? $safe;
    return preg_replace('/\*([^*]+)\*/', '<strong>$1</strong>', $safe) ?? $safe;
}

function render_parts(array $parts): string
{
    $html = '';
    foreach ($parts as $part) {
        if ($part['type'] === 'pull') {
            $html .= '<p class="event-pull">' . e($part['text']) . '</p>';
        } elseif ($part['type'] === 'ul') {
            $html .= '<ul>';
            foreach ($part['items'] as $item) {
                $html .= '<li>' . inline_html($item) . '</li>';
            }
            $html .= '</ul>';
        } else {
            $html .= '<p>' . inline_html($part['text']) . '</p>';
        }
    }
    return $html;
}

function group_copy(string $text): array
{
    $groups = [];
    $index = -1;
    foreach (parse_copy($text) as $block) {
        if ($block['type'] === 'h') {
            $groups[] = ['heading' => $block['text'], 'parts' => []];
            $index = array_key_last($groups);
            continue;
        }
        if ($block['type'] === 'ul') {
            $groups[] = ['heading' => '', 'parts' => [$block]];
            $index = -1;
            continue;
        }
        if ($index < 0) {
            $groups[] = ['heading' => '', 'parts' => []];
            $index = array_key_last($groups);
        }
        $groups[$index]['parts'][] = $block;
    }
    return array_values(array_filter($groups, static fn ($group) => $group['heading'] !== '' || $group['parts']));
}

function point_label(string $heading, int $position): array
{
    $title = $heading;
    if (preg_match('/^\d+\.\s+(.+)$/', $heading, $match)) {
        $title = $match[1];
    }
    return ['index' => str_pad((string) $position, 2, '0', STR_PAD_LEFT), 'title' => $title];
}

function split_lead(array $parts): array
{
    $first = $parts[0] ?? null;
    if (!$first || ($first['type'] ?? '') !== 'p') {
        return ['lead' => '', 'parts' => $parts];
    }
    if (!preg_match('/^([A-Za-z][A-Za-z &\/-]{1,32})\.\s+(\S.*)$/', (string) $first['text'], $match)) {
        return ['lead' => '', 'parts' => $parts];
    }
    $lead = trim($match[1]);
    if (count(preg_split('/\s+/', $lead) ?: []) > 3) {
        return ['lead' => '', 'parts' => $parts];
    }
    $rest = $parts;
    $rest[0]['text'] = trim($match[2]);
    return ['lead' => $lead, 'parts' => $rest];
}

function render_section_copy(string $text): string
{
    $groups = group_copy($text);
    if (!$groups) {
        return '';
    }
    $chunks = [];
    foreach ($groups as $group) {
        if ($group['heading'] !== '') {
            $last = $chunks ? array_key_last($chunks) : null;
            if ($last !== null && $chunks[$last]['type'] === 'points') {
                $chunks[$last]['items'][] = $group;
            } else {
                $chunks[] = ['type' => 'points', 'items' => [$group]];
            }
            continue;
        }
        $chunks[] = ['type' => 'note', 'group' => $group];
    }
    $html = '<div class="event-prose event-section-copy">';
    foreach ($chunks as $chunk) {
        if ($chunk['type'] === 'note') {
            $html .= '<div class="event-note">' . render_parts($chunk['group']['parts']) . '</div>';
            continue;
        }
        $count = count($chunk['items']);
        $layout = $count > 4 ? 'list' : ($count > 1 ? 'columns' : 'single');
        $html .= '<div class="event-points is-' . $layout . '">';
        foreach ($chunk['items'] as $pointIndex => $group) {
            $label = point_label($group['heading'], $pointIndex + 1);
            $split = split_lead($group['parts']);
            $html .= '<article class="event-point"><p class="event-point-index">' . e($label['index']) . '</p><div class="event-point-copy"><h3>' . e($label['title']) . '</h3>';
            if ($split['lead'] !== '') {
                $html .= '<p class="event-point-label">' . e($split['lead']) . '</p>';
            }
            $html .= render_parts($split['parts']) . '</div></article>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}

function same_title(string $left, string $right): bool
{
    $normalize = static fn (string $value) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($value)) ?? '');
    $a = $normalize($left);
    return $a !== '' && $a === $normalize($right);
}

function render_prose(string $text, string $skipTitle = ''): string
{
    $blocks = parse_copy($text);
    if ($blocks && $blocks[0]['type'] === 'h' && same_title($blocks[0]['text'], $skipTitle)) {
        array_shift($blocks);
    }
    $html = '';
    foreach ($blocks as $block) {
        if ($block['type'] === 'h') {
            $tag = ((int) $block['level'] === 1) ? 'h2' : 'h3';
            $html .= '<' . $tag . '>' . e($block['text']) . '</' . $tag . '>';
        } elseif ($block['type'] === 'pull') {
            $html .= '<p class="event-pull">' . e($block['text']) . '</p>';
        } elseif ($block['type'] === 'ul') {
            $html .= '<ul>';
            foreach ($block['items'] as $item) {
                $html .= '<li>' . inline_html($item) . '</li>';
            }
            $html .= '</ul>';
        } else {
            $html .= '<p>' . inline_html($block['text']) . '</p>';
        }
    }
    return $html;
}

function plain_excerpt(string $text, int $limit = 180): string
{
    $plain = preg_replace('/\*\*([^*]+)\*\*/', '$1', $text) ?? $text;
    $plain = preg_replace('/\*([^*]+)\*/', '$1', $plain) ?? $plain;
    $plain = preg_replace('/^#{1,3}\s+/m', '', $plain) ?? $plain;
    $plain = preg_replace('/^[-*]\s+/m', '', $plain) ?? $plain;
    $parts = preg_split("/\n{2,}/", $plain) ?: [''];
    $plain = trim(preg_replace('/\s+/u', ' ', $parts[0]) ?? '');
    if (mb_strlen($plain) <= $limit) {
        return $plain;
    }
    $cut = mb_substr($plain, 0, $limit - 3);
    $cut = preg_replace('/\s+\S*$/u', '', $cut) ?? $cut;
    return $cut . '…';
}

function home_excerpt(string $text): string
{
    $plain = preg_replace('/\*\*([^*]+)\*\*/', '$1', $text) ?? $text;
    $plain = preg_replace('/\*([^*]+)\*/', '$1', $plain) ?? $plain;
    $plain = preg_replace('/^#{1,3}\s+/m', '', $plain) ?? $plain;
    $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');
    if (mb_strlen($plain) <= 160) {
        return $plain;
    }
    $cut = mb_substr($plain, 0, 157);
    $cut = preg_replace('/\s+\S*$/u', '', $cut) ?? $cut;
    return $cut . '…';
}

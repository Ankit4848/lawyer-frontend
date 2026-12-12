<?php
// Before-chat questions: what the widget asks before the first message
$cfg = [
    'table' => 'chat_fields',
    'title' => 'Before-chat questions',
    'nav' => 'chat-fields',
    'intro' => 'Questions asked before a chat starts. Answers are saved with the chat. For a list, write one option per line; the visitor must pick one of them.',
    'search' => ['name', 'label', 'options'],
    'fields' => [
        ['name' => 'name', 'label' => 'Field key', 'type' => 'text', 'required' => true, 'help' => 'letters and _ only, e.g. name, phone, email'],
        ['name' => 'label', 'label' => 'Question shown', 'type' => 'text', 'required' => true],
        ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['text' => 'Short text', 'email' => 'Email', 'phone' => 'Phone', 'select' => 'List (choose one)', 'textarea' => 'Long text']],
        ['name' => 'options', 'label' => 'List options', 'type' => 'lines', 'help' => 'one per line, only for “List”'],
        ['name' => 'required', 'label' => 'Required', 'type' => 'check'],
        ['name' => 'when_status', 'label' => 'Ask', 'type' => 'select', 'options' => ['any' => 'Live or away', 'live' => 'Only when someone is online', 'away' => 'Only when nobody is online']],
    ],
    'validate' => function ($r) {
        if (!preg_match('~^[a-z][a-z0-9_]{0,39}$~', $r['name'])) {
            return 'The field key may use lower-case letters, digits and _ only.';
        }
        if ($r['type'] === 'select' && trim($r['options']) === '') {
            return 'A list needs at least one option.';
        }
        return '';
    },
    'summary' => function ($r) {
        $types = ['text' => 'Short text', 'email' => 'Email', 'phone' => 'Phone', 'select' => 'List', 'textarea' => 'Long text'];
        $when = ['any' => 'always', 'live' => 'when someone is online', 'away' => 'when nobody is online'];
        return '<span>' . e($r['label']) . '</span><small class="muted">' . e(($types[$r['type']] ?? $r['type']) . ' · ' . ($r['required'] ? 'required' : 'optional')
            . ' · asked ' . ($when[$r['when_status']] ?? '') . ($r['type'] === 'select' ? ' · ' . count(array_filter(preg_split('~\R~', (string) $r['options']), 'strlen')) . ' options' : '')) . '</small>';
    },
];
require __DIR__ . '/includes/chat-rules.php';

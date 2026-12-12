<?php
// Opening messages: short invitations the chat shows by itself on certain pages
$status = ['any' => 'Live or away', 'live' => 'Only when someone is online', 'away' => 'Only when nobody is online'];
$cfg = [
    'table' => 'chat_triggers',
    'title' => 'Opening messages',
    'nav' => 'chat-triggers',
    'intro' => 'Short messages the chat shows by itself, e.g. after someone spends a minute on the consultation form. Keep them informative, not pushy: the Bar Council of India rules do not allow soliciting work.',
    'search' => ['name', 'message', 'show_paths'],
    'fields' => [
        ['name' => 'name', 'label' => 'Name (for you)', 'type' => 'text', 'required' => true],
        ['name' => 'message', 'label' => 'Message shown to the visitor', 'type' => 'textarea', 'required' => true],
        ['name' => 'when_status', 'label' => 'Show', 'type' => 'select', 'options' => $status],
        ['name' => 'delay_seconds', 'label' => 'After (seconds on the page)', 'type' => 'number', 'default' => '20'],
        ['name' => 'min_pages', 'label' => 'After at least (pages this visit)', 'type' => 'number', 'default' => '0'],
        ['name' => 'device', 'label' => 'Device', 'type' => 'select', 'options' => ['any' => 'Any device', 'Desktop' => 'Desktop', 'Mobile' => 'Mobile', 'Tablet' => 'Tablet']],
        ['name' => 'visitor_type', 'label' => 'Visitor', 'type' => 'select', 'options' => ['any' => 'New or returning', 'new' => 'New visitors', 'returning' => 'Returning visitors']],
        ['name' => 'frequency', 'label' => 'At most', 'type' => 'select', 'options' => ['session' => 'Once per visit', 'day' => 'Once per day', 'visitor' => 'Once per visitor']],
        ['name' => 'show_paths', 'label' => 'Only on these pages', 'type' => 'lines', 'help' => 'one per line, * = anything; empty = every page'],
        ['name' => 'exclude_paths', 'label' => 'Never on these pages', 'type' => 'lines', 'help' => 'one per line'],
    ],
    'summary' => function ($r) use ($status) {
        $bits = [$status[$r['when_status']] ?? $r['when_status'], 'after ' . (int) $r['delay_seconds'] . ' s'];
        if ((int) $r['min_pages'] > 0) {
            $bits[] = 'after ' . (int) $r['min_pages'] . ' pages';
        }
        if ($r['device'] !== 'any') {
            $bits[] = $r['device'];
        }
        if ($r['visitor_type'] !== 'any') {
            $bits[] = $r['visitor_type'] . ' visitors';
        }
        $bits[] = ['session' => 'once per visit', 'day' => 'once a day', 'visitor' => 'once per visitor'][$r['frequency']] ?? '';
        $pages = trim((string) $r['show_paths']) !== '' ? str_replace("\n", ', ', trim($r['show_paths'])) : 'every page';
        return '<span>' . e(mb_strimwidth($r['message'], 0, 140, '…')) . '</span><small class="muted">' . e(implode(' · ', array_filter($bits)))
            . ' · on ' . e(mb_strimwidth($pages, 0, 80, '…')) . '</small>';
    },
];
require __DIR__ . '/includes/chat-rules.php';

<?php
// Automatic answers: replies sent at once when a visitor's message contains certain words
$status = ['any' => 'Live or away', 'live' => 'Only when someone is online', 'away' => 'Only when nobody is online'];
$cfg = [
    'table' => 'chat_auto_replies',
    'title' => 'Automatic answers',
    'nav' => 'chat-replies',
    'intro' => 'When a visitor’s message contains the keywords (whole words), this answer is sent at once. The <strong>first</strong> matching entry wins, so order matters. '
        . 'Placeholders such as {address}, {phone_1}, {whatsapp}, {hours}, {consultation_link}, {guides:cheque-bounce} are filled from Site Settings. Answers must never give legal advice.',
    'search' => ['name', 'keywords', 'reply'],
    'fields' => [
        ['name' => 'name', 'label' => 'Name (for you)', 'type' => 'text', 'required' => true],
        ['name' => 'keywords', 'label' => 'Keywords', 'type' => 'text', 'required' => true, 'help' => 'comma-separated; whole words'],
        ['name' => 'match_mode', 'label' => 'Match', 'type' => 'select', 'options' => ['any' => 'Any of the keywords', 'all' => 'All of the keywords']],
        ['name' => 'reply', 'label' => 'Answer', 'type' => 'textarea', 'required' => true],
        ['name' => 'when_status', 'label' => 'Use', 'type' => 'select', 'options' => $status],
        ['name' => 'max_per_chat', 'label' => 'Stop after (times per chat)', 'type' => 'number', 'default' => '1', 'help' => '0 = no limit'],
    ],
    'summary' => function ($r) use ($status) {
        return '<span class="mono">' . e($r['keywords']) . '</span><span>' . e(mb_strimwidth($r['reply'], 0, 140, '…')) . '</span><small class="muted">'
            . e(($r['match_mode'] === 'all' ? 'all keywords' : 'any keyword') . ' · ' . ($status[$r['when_status']] ?? '') . ' · '
            . ((int) $r['max_per_chat'] ? 'at most ' . (int) $r['max_per_chat'] . '× per chat' : 'no limit')) . '</small>';
    },
];
require __DIR__ . '/includes/chat-rules.php';

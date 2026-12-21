<?php

declare(strict_types=1);

// Render a school fee-reminder DLT template and check its segments.
// Run: php examples/fee-reminder.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\DltTemplate\DltCategory;
use NoorInfotech\DltTemplate\DltTemplate;
use NoorInfotech\DltTemplate\PeId;
use NoorInfotech\DltTemplate\SenderId;
use NoorInfotech\DltTemplate\TemplateId;

$template = new DltTemplate(
    'Dear Parent, fee of Rs.{#var#} for {#var#} is due on {#var#}. '
    . 'Please pay at the school office. - Sunrise School',
    maxVariableLength: 30,
);

echo 'Variables: ', $template->variableCount(), PHP_EOL;

$message = $template->message(['1500', 'Aarav', '10 Jan 2027']);
echo $message->text(), PHP_EOL;
echo $message->encoding()->label(), ', ', $message->unitCount(), ' units, ',
    $message->segments(), ' segment(s), ',
    $message->remainingInLastSegment(), ' units left', PHP_EOL;

// Format-only checks (fictional IDs) — registration lives on your DLT platform.
$senderId = SenderId::fromString('AD-SUNRIS');
$category = DltCategory::fromString('service implicit');
echo 'Sender: ', $senderId, ' (', $senderId->kind(), '), category: ', $category->value,
    ', header kind matches: ', $senderId->matchesCategory($category) ? 'yes' : 'no', PHP_EOL;
echo 'PE ID format ok: ', PeId::isValid('1001234567890123456') ? 'yes' : 'no', PHP_EOL;
echo 'Template ID format ok: ', TemplateId::isValid('1107161234567890123') ? 'yes' : 'no', PHP_EOL;

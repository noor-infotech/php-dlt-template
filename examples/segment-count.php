<?php

declare(strict_types=1);

// Why a Hindi SMS can cost two segments while the English version costs one.
// Run: php examples/segment-count.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\DltTemplate\DltTemplate;
use NoorInfotech\DltTemplate\SegmentCounter;

$english = "Dear Parent, the last date to pay your child's school fee is 10 January. "
    . 'Please pay at the school office.';
$hindi = 'प्रिय अभिभावक, आपके बच्चे की फीस जमा करने की अंतिम तिथि 10 जनवरी है। - Sunrise School';

foreach (['English' => $english, 'Hindi' => $hindi] as $label => $text) {
    $message = SegmentCounter::analyze($text);
    echo $label, ': ', $message->encoding()->label(), ', ',
        $message->characterCount(), ' characters, ',
        $message->segments(), ' segment(s)', PHP_EOL;
}

// One character outside GSM-7 (here ₹) switches the whole message to Unicode.
echo 'Rs.1500 is GSM-7: ', SegmentCounter::isGsm7('Fee of Rs.1500 is due.') ? 'yes' : 'no', PHP_EOL;
echo '₹1500 is GSM-7: ', SegmentCounter::isGsm7('Fee of ₹1500 is due.') ? 'yes' : 'no', PHP_EOL;

// OTP template, rendered and counted in one step.
$otp = (new DltTemplate('Your Sunrise School OTP is {#var#}. Do not share it with anyone.'))
    ->message(['482913']);
echo $otp->text(), PHP_EOL;
echo $otp->encoding()->label(), ', ', $otp->unitCount(), ' units, ',
    $otp->segments(), ' segment(s)', PHP_EOL;

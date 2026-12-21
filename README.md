# php-dlt-template

Indian DLT SMS templates in plain PHP — **render `{#var#}` placeholders**,
**validate sender ID / PE ID / template ID formats**, and **count GSM-7
vs Unicode SMS segments** before you send. Offline, immutable value
objects, typed exceptions, zero dependencies, no framework required.
No sending, no gateway, no credentials.

By [Noor Infotech & Software Solutions](https://noorinfotech.co.in),
Malegaon, India. Pairs naturally with
[php-whatsapp-order-link](https://github.com/noor-infotech/php-whatsapp-order-link):
get the message right before you send it, on either channel.

## Install

```bash
composer require noor-infotech/php-dlt-template
```

Requires PHP 8.2+.

## 30-second example

```php
use NoorInfotech\DltTemplate\DltTemplate;

$template = new DltTemplate(
    'Dear Parent, fee of Rs.{#var#} for {#var#} is due on {#var#}. '
    . 'Please pay at the school office. - Sunrise School',
    maxVariableLength: 30,
);

echo $template->variableCount(); // 3

$message = $template->message(['1500', 'Aarav', '10 Jan 2027']);
echo $message->text();
// Dear Parent, fee of Rs.1500 for Aarav is due on 10 Jan 2027. Please pay at the school office. - Sunrise School
echo $message->encoding()->label();        // GSM-7
echo $message->unitCount();                // 110
echo $message->segments();                 // 1
echo $message->remainingInLastSegment();   // 50
```

The variable count must match the placeholder count exactly. Empty or
whitespace-only values, values with line breaks or placeholder-like text
(`{#`, `#}`), and values over the optional maximum length are rejected
with a typed exception instead of reaching an operator scrubber.
Malformed templates (`{#var}`, `{#name#}`, a stray `#}`) are rejected
when the `DltTemplate` is constructed. Fixed text is preserved exactly.

Placeholders are `{#var#}`; the upper-case `{#VAR#}` form and the tagged
placeholder names some DLT portals use (`{#numeric#}`,
`{#alphanumeric#}`, `{#url#}`, `{#email#}`, `{#cbn#}`, and the short
forms `{#num#}`, `{#alp#}`, `{#urg#}`, `{#uro#}`, `{#eml#}`) are also
recognised and reported by `placeholderTypes()`. Substituted values are
not type-checked against the tag, because portals differ.

Many DLT portals cite a 30-character limit per variable. It is opt-in
here (`maxVariableLength:` on the constructor, or per-variable limits on
`render()` / `message()`) — confirm the limit on your platform.

## The Hindi segment surprise

An SMS is GSM-7 only if **every** character fits the GSM-7 alphabet:
160 characters in one segment, 153 per segment when concatenated. One
character outside it — Hindi text, the ₹ sign, a curly quote, an emoji —
switches the whole message to Unicode (UCS-2): 70 characters in one
segment, 67 per segment concatenated. So a shorter Hindi message can
cost more segments than a longer English one:

```php
use NoorInfotech\DltTemplate\SegmentCounter;

$english = "Dear Parent, the last date to pay your child's school fee is 10 January. "
    . 'Please pay at the school office.';
$hindi = 'प्रिय अभिभावक, आपके बच्चे की फीस जमा करने की अंतिम तिथि 10 जनवरी है। - Sunrise School';

SegmentCounter::analyze($english)->segments(); // 1 (GSM-7, 105 characters)
SegmentCounter::analyze($hindi)->segments();   // 2 (Unicode, 85 characters)

SegmentCounter::isGsm7('Fee of Rs.1500 is due.'); // true
SegmentCounter::isGsm7('Fee of ₹1500 is due.');   // false — ₹ is not in GSM-7
```

GSM-7 extension characters (`€ { } [ ] ~ | ^ \` and form feed) count as
two septets each. For Unicode, characters above U+FFFF (most emoji)
count as two UTF-16 units. `characterCount()` counts Unicode code
points, not graphemes — a Hindi conjunct or a flag emoji is several
code points.

An OTP template works the same way:

```php
$otp = (new DltTemplate('Your Sunrise School OTP is {#var#}. Do not share it with anyone.'))
    ->message(['482913']);
echo $otp->text();                 // Your Sunrise School OTP is 482913. Do not share it with anyone.
echo $otp->encoding()->label();    // GSM-7
echo $otp->segments();             // 1
```

## Sender ID, PE ID, template ID and category (format only)

```php
use NoorInfotech\DltTemplate\DltCategory;
use NoorInfotech\DltTemplate\PeId;
use NoorInfotech\DltTemplate\SenderId;
use NoorInfotech\DltTemplate\TemplateId;

$senderId = SenderId::fromString('AD-SUNRIS'); // also SUNRIS, 612345, VM-612345, AD-SUNRIS-S
echo $senderId;              // AD-SUNRIS (normalised to upper case)
echo $senderId->prefix();    // AD
echo $senderId->header();    // SUNRIS
echo $senderId->kind();      // alphabetic (six digits would be "numeric")

$category = DltCategory::fromString('service implicit'); // DltCategory::ServiceImplicit
$senderId->matchesCategory($category); // true (advisory — see below)

PeId::isValid('1001234567890123456');       // true (fictional ID)
TemplateId::isValid('1107161234567890123'); // true (fictional ID)
PeId::isValid('100123456789012345', minLength: 19, maxLength: 19); // false — strict 19-digit check
```

Sender headers are six letters (transactional/service) or six digits
(promotional), optionally with a two-letter operator/circle prefix
(`AD-`, `VM-`, …) and an optional category suffix letter (`-P`, `-S`,
`-T`, `-G`). PE IDs and template IDs are commonly issued as 19-digit
numbers; the default check accepts 15–19 digits because operators and
aggregators vary, and you can tighten it with `minLength:` /
`maxLength:`. Categories are `promotional`, `transactional`,
`service-implicit` and `service-explicit` (case, spaces and underscores
tolerated). `matchesCategory()` compares the header kind with the kind
commonly associated with the category — advisory only, as header rules
have changed over time.

## API

All classes are immutable (`readonly`) and live in
`NoorInfotech\DltTemplate`.

### `DltTemplate`

| Method | Returns |
| --- | --- |
| `new DltTemplate(string $template, ?int $maxVariableLength = null)` | Template; throws on empty/malformed placeholder syntax |
| `DltTemplate::fromString(...)` | Same, as a factory |
| `template()` | Original template text |
| `variableCount()` | Number of placeholders |
| `placeholderTypes()` | `list<string>`, e.g. `['var', 'numeric']` |
| `maxVariableLength()` | Configured limit or `null` |
| `render(array $variables, array\|int\|null $maxVariableLengths = null)` | Rendered string; exact count match required |
| `message(array $variables, ...)` | Rendered `SmsMessage` with encoding/segments |

### `SegmentCounter`, `SmsMessage`, `SmsEncoding`

| Method | Returns |
| --- | --- |
| `SegmentCounter::analyze(string $text)` | `SmsMessage` |
| `SegmentCounter::countSegments(string $text)` | `int` (empty text = 0) |
| `SegmentCounter::encodingFor(string $text)` / `isGsm7(string $text)` | `SmsEncoding` / `bool` |
| `SmsMessage::text()` / `encoding()` / `isGsm7()` / `isUnicode()` | as named |
| `SmsMessage::characterCount()` | Unicode code points |
| `SmsMessage::unitCount()` | GSM-7 septets or UTF-16 units — what fills segments |
| `SmsMessage::segments()` / `isMultipart()` | Segment count / `segments() > 1` |
| `SmsMessage::segmentCapacity()` | 160 or 153 (GSM-7), 70 or 67 (Unicode) |
| `SmsMessage::remainingInLastSegment()` | Units free before another segment |
| `SmsEncoding::Gsm7` / `::Unicode` | `label()`, `singleSegmentCapacity()`, `concatenatedSegmentCapacity()` |

### `SenderId`, `PeId`, `TemplateId`, `DltCategory`

| Method | Returns |
| --- | --- |
| `SenderId::fromString(string $id)` / `SenderId::isValid(string $id)` | `SenderId` / `bool` |
| `prefix()` / `header()` / `suffix()` / `kind()` | Parts of the header; kind is `alphabetic` or `numeric` |
| `isAlphabetic()` / `isNumeric()` / `matchesCategory(DltCategory $c)` | `bool` (last one advisory) |
| `PeId::fromString(string $id, int $minLength = 15, int $maxLength = 19)` / `PeId::isValid(...)` | `PeId` / `bool` |
| `TemplateId::fromString(...)` / `TemplateId::isValid(...)` | Same shape as `PeId` |
| `DltCategory::fromString(string $category)` / `DltCategory::isValid(string $category)` | `DltCategory` / `bool` |
| `DltCategory::commonlyExpectedSenderKind()` | `alphabetic` or `numeric` (advisory) |

Invalid input throws typed exceptions (all extend
`InvalidArgumentException`): `InvalidTemplate`, `InvalidVariable`,
`InvalidSenderId`, `InvalidDltId`, `InvalidCategory` and
`InvalidMessage`, in `NoorInfotech\DltTemplate\Exception`.

Runnable scripts are in [`examples/`](examples/): `fee-reminder.php`
and `segment-count.php`.

## What this does not do

- **No sending.** This library renders and validates locally. It has no
  gateway integration, no API keys and no network calls. Sending through
  your aggregator or operator is your own integration.
- **No DLT registration.** It cannot register a Principal Entity, header
  or template, and format checks do not prove anything is registered,
  approved or bound to your PE ID.
- **Not TRAI or operator compliance advice.** Template approval and
  matching rules, variable limits, header rules, category/consent rules,
  permitted hours and DND behaviour vary by operator and aggregator and
  change over time. Confirm them with your DLT platform before sending.
- **Segment counts are an estimate.** They follow the standard GSM-7 /
  UCS-2 rules; how an operator or aggregator bills or splits a message
  can still differ.
- **Not affiliated** with TRAI or any telecom operator. "DLT" is used
  descriptively.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security reports:
[SECURITY.md](SECURITY.md).

## Licence

MIT — see [LICENSE](LICENSE).

Built by Noor Infotech, Malegaon — school ERP, custom software and web
platforms since 2010. Questions about a project?
[Book a free consultation](https://noorinfotech.co.in).

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `DltTemplate`: render `{#var#}` placeholders (upper-case `{#VAR#}` and
  tagged portal placeholder names also recognised), exact variable-count
  matching, empty/line-break/placeholder-like variable rejection, and
  optional per-variable maximum length checks. Malformed placeholder
  syntax is rejected at construction.
- `SegmentCounter` / `SmsMessage` / `SmsEncoding`: GSM-7 vs Unicode
  (UCS-2) detection and segment counting (160/153 GSM-7, 70/67 Unicode),
  GSM-7 extension characters counted as two septets, characters above
  U+FFFF counted as two UTF-16 units.
- `SenderId`: format-only validation of six-letter / six-digit headers,
  optional two-letter operator prefix (`AD-NOORIN`) and category suffix.
- `PeId` / `TemplateId`: format-only digit-string validation, 15–19
  digits by default (commonly 19), configurable length range.
- `DltCategory`: promotional / transactional / service-implicit /
  service-explicit parsing. Category-name validation only — not
  compliance advice.
- Typed exceptions: `InvalidTemplate`, `InvalidVariable`,
  `InvalidSenderId`, `InvalidDltId`, `InvalidCategory`, `InvalidMessage`.
- Zero runtime dependencies. No sending, no gateway, no credentials.

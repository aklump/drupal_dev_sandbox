<!--
id: changelog
tags: ''
-->

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.0.12] - 2026-12-29

### Changed

- Widened `core_version_requirement` to add Drupal 12 (`^12`).
- Declared PHP `>=7.4` as the minimum version in Composer metadata.
- Updated the Composer license identifier to `GPL-2.0-or-later`.

### Removed

- Drupal 8 support (`^8` dropped from `core_version_requirement`). The event subscriber's `ControllerEvent` type requires Symfony 4.3+, so the module never worked on Drupal 8's Symfony 3.4.

### Fixed

- `EventSubscriber\Sandbox::getSubscribedEvents()` now declares the `: array` return type
  `Symfony\Component\EventDispatcher\EventSubscriberInterface` requires as of Symfony 8 (used by Drupal 12) — the prior untyped signature fatal-errored on container compile ("Declaration ... must be compatible with ... EventSubscriberInterface::getSubscribedEvents():
  array").
- Replaced the two `Request::get('sb')` / `Request::get('theme')` calls — `Request::get()` was
  deprecated in Symfony 7.4 and removed outright in Symfony 8 — with a private
  `getRequestParam()` helper that preserves the old attributes → query → request-body lookup
  order, including array-valued query and request-body parameters, while retaining PHP 7.4
  compatibility.
- Updated the missing sandbox-file exception message to describe the actual file path.

### Security

- Restricted `?sb=1` execution to users with the `access developer sandbox` permission. Grant it to developer roles; the user with uid 1 already has it.

## [0.0.11] - 2026-07-21

### Changed

- Internal build and documentation tooling updates only.

## [0.0.10] - 2026-02-04

### Added

- The ability to return render array to be rendered in active theme.

## [0.0.6] - 2024-04-23

### Changed

- The location from _private://dev\_sandbox.inc_ to _.../web/../dev\_sandbox.inc_

### Fixed

- Design problem that caused _dev\_sandbox.inc_ to get deleted on remove sync with _private://_
- Issue that showed stream_set_option() not supported when using the controller.


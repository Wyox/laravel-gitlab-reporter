# Changelog

## 3.2.0

### Added
- Exceptions in queued jobs are reported as a job incident: the summary names the job, queue, connection and attempt,
  and the issue is deduplicated on the job class instead of the worker's command line, so a Horizon restart no longer
  opens a new issue for the same error. Existing open issues for job errors get one new issue.
- Final job failures can be reported from a `Queue::failing` listener (see README), which covers timeouts, exhausted
  attempts and exceptions Laravel doesn't report.

### Fixed
- An exception reported twice in one process, for example by a failing-job listener and the exception handler, is sent
  to GitLab once.

## 3.1.0

### Security
- Only the user's `id` is reported by default (`user-fields`); the whole user row, password hash included, used to be sent.
- Redaction works on copies, so the live request and session are no longer changed (which could log users out).
- The built-in redaction list always applies, is broader, and ignores case and `_`/`-`/`.` (`apiToken` = `api_token`).
  Query strings in URL values (like the session's previous URL) are redacted too.
- SQL bindings, console option values and stack trace arguments are left out of reports.
- Client-controlled values can't inject markdown, mentions or quick actions; titles put the message in a code span.
- Invalid UTF-8 no longer makes a report fail silently.
- The GitLab token is no longer sent along when GitLab redirects.
- Recurrence notes only go to issues created by the reporter itself.
- `debug` logs failures instead of dumping them into the HTTP response.

### Added
- `message-redactor`, `sql-bindings`, `rate-limit` (default 30/min), `timeout` (default 5s) and options to switch off
  the host, client IP, user agent and code excerpt.
- Failed reports and reaching the rate limit are logged.
- A `Gitlab\Client` bound in the container is used, so the HTTP client can be swapped out.

### Changed
- Errors are deduplicated on the route template, not the concrete path or Host. Existing open issues get one new issue.
- Requires guzzle `^7.15.2|^8.0.1` and psr7 `^2.12.3|^3.0`; Guzzle 8 works with Laravel 13.
- Tested on PHP 8.2 to 8.5 with Laravel 12 and 13.
- Fixed titles and descriptions being cut in the middle of a multibyte character.

## 3.0.0

### Breaking
- Dropped Laravel 11 support; the package now targets Laravel 12 and 13 (PHP 8.2+).
- Issue deduplication hashes changed. Exception messages are now normalized
  (numbers, UUIDs and long hashes are masked) before hashing, so an error that
  only differs by a dynamic id no longer creates a brand-new issue every time.
  Existing open issues created by 2.x will not match the new hashes.

### Fixed
- Query parameters are now rendered in HTTP reports (the section previously
  always showed "No Query parameters" due to an undefined variable).
- Console (command) reports now show the exception message instead of the
  literal text `{ $message }`.
- Redacted, non-string scalar values (booleans, integers, null) keep their
  original type instead of being coerced to a string.

### Added
- The full previous-exception chain (`getPrevious()`) is now rendered under a
  "Caused by" section, including each cause's type, location and trace.
- A "Code" section showing a source excerpt around the throwing line.
- A "Context" section with environment, Laravel/PHP version, host, timestamp,
  and (for HTTP requests) client IP and user agent.
- Recurring errors now leave a throttled "occurred again" note on the existing
  open issue instead of being silently dropped.
- Redaction matching is now case-insensitive and the default redacted-field
  list was expanded (tokens, secrets, authorization, api keys, etc.).

## 2.1.1
- Upgrade dependencies
- Upgrade to m4tthumphrey/php-gitlab-api 12.0.0


## 2.1.0

- Support latest laravel
- Minimal php version is 8.1

## 2.0.0

- Change minimal requirements to Laravel 9 and higher and PHP 8.0
- Upgrade dependencies related to the change above
- Add migration guide for 1.x.x to 2.0.0
- Use local caching, so we don't have to query the server everytime an Exception occurs (can be configured in the config)
- Generate markdown for Gitlab issues in a different way
- Distinguish between http requests and cli commands (issue will look different too)
- Reduce output from Query params, POST, Session and User as a lot of additional but not useful data was put into the issue description

## 1.1.4

- Remove debug `dump()` when an internal exception occurred.

## 1.1.3

- Update packages dependencies
- Remove deprecated usage of `Client::create()` and use `new Gitlab\Client()` instead.

## 1.1.2

- Update packages dependencies

## 1.1.1

- Fix labels not being applied from configuration
- Add support for Laravel 8
- Ability to add labels when reporting (thanks menkaff!)

## 1.1.0

- Add proper support for Laravel 7 by replacing Exception with Throwable

## 1.0.1

- Add support for Laravel 7

## 1.0.0

- Update requirements to PHP 7.1
- Update readme with a better check if gitlab.report is bound
- Add details tag to markdown messages to hide GET/POST/SESSION by default in an issue
- Add user details if available to the ticket
- Refactor code
- Update to latest guzzlehttp and php-gitlab-api

## 0.0.7

Updated readme to reflect a production environment where the config is cached and env() calls are no longer working.

- Update readme to change env('APP_ENV') entry to config('app.env') for production environments

## 0.0.6

- Added support for Laravel 5.8

## 0.0.5

- Ability to add labels to a ticket

## 0.0.1

- Initial release


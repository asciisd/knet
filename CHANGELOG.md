# Release Notes

## [v8.2.3 (2026-12-17)](https://github.com/asciisd/knet/compare/v8.2.2...v8.2.3)
### Fixed
- Refunds through cashier-core that KNET approves (`CAPTURED`) are now recorded as succeeded and fire `RefundSucceeded`. They were recorded as failed and fired `RefundFailed`. Any other result is a failure, as KNET's manual requires. Existing rows are not corrected.
- The cashier-core driver no longer loses 0.01 KWD on amounts such as 19.99, which it reported as 1998 minor units instead of 1999. Full refunds through cashier-core 2.x then came up 0.01 KWD short.

## [v8.2.2 (2026-12-17)](https://github.com/asciisd/knet/compare/v8.2.1...v8.2.2)
### Fixed
- Error callbacks that KNET posts without `trandata` (for example `IPAY0100103`, denied by risk) are no longer answered with a 403. The customer is redirected to the error page. The transaction is not changed, because these callbacks are not signed: use the inquiry service to get the real status.
- The `payment_error` validation message now contains the reason KNET gave in `ErrorText`, instead of always "Payment processing failed".
- `GET /knet/error` runs in the `web` middleware group, so the flashed `knet_error` data and validation errors reach `knet.redirect_url`.
- A callback with encrypted `trandata` is always processed, even when its URL also contains `Error`.

## [v8.2.1 (2026-12-10)](https://github.com/asciisd/knet/compare/v8.2.0...v8.2.1)
### Changed
- Test against Laravel 13 and PHP 8.5/8.6: dev dependencies allow `orchestra/testbench` ^11, `phpunit/phpunit` ^12 and `phpstan/phpstan` ^2. No runtime change.

## [v8.2.0 (2026-10-14)](https://github.com/asciisd/knet/compare/v8.1.0...v8.2.0)
### Changed
- Allow `asciisd/cashier-core` ^3.0 alongside ^2.1. Core 3.0 only removes Paytiko support, which this package never used.

## [v7.1.0 (2026-3-9)](https://github.com/asciisd/knet/compare/v7.0.0...v7.1.0)
### Added
- KFAST faster checkout support via `payWithKfast()` on the `HasKnet` trait
- `kfastToken()` method for auto-generating 8-digit customer tokens
- UDF3 validation enforcing exactly 8 numeric digits for KFAST tokens
- `refund()` convenience method on the `HasKnet` trait
- Refund validation (non-refundable, exceeds amount, zero/negative)
- `KnetRefundSucceeded` and `KnetRefundFailed` events
- `isRefunded()` helper on `KnetTransaction`
- Refund amount tracking on original transaction (`refund_amount`)
- K-064 Integration Manual v1.4 documentation
### Changed
- Refund service now validates before processing and dispatches events

## [v1.1.16 (2020-2-11)](https://github.com/asciisd/knet/compare/v1.1.15...v1.1.16)
### Added
- Knet Facade
- Knet Command to check for credentials
- Lang file

### Remove
- Remove Invoice class

## [v1.1.15 (2019-12-11)](https://github.com/asciisd/knet/compare/v1.1.14...v1.1.15)
### Added
- KnetTransactionCreated event
### Fixes
- Minor issues

## [v1.1.14 (2019-12-11)](https://github.com/asciisd/knet/compare/v1.1.13...v1.1.14)
### Added
- KnetTransactionUpdated Event

## [v1.1.13 (2019-12-6)](https://github.com/asciisd/knet/compare/v1.1.12...v1.1.13)
### Added
- Ability to override `trackid` as a second argument on pay method as array
- Ability to add `udf1, udf2, udf3, udf4, udf5` as a second argument on pay method as array
## [v1.1.12 (2019-12-3)](https://github.com/asciisd/knet/compare/v1.1.11...v1.1.12)
### Changes
- Handle errors from get request

## [v1.1.11 (2019-12-3)](https://github.com/asciisd/knet/compare/v1.1.10...v1.1.11)
### Fixes
- Minor Issues

## [v1.1.10 (2019-12-3)](https://github.com/asciisd/knet/compare/v1.1.9...v1.1.10)
### Fixes
- Minor Issues

## [v1.1.9 (2019-12-3)](https://github.com/asciisd/knet/compare/v1.1.8...v1.1.9)
### Fixes
- Handle errors from get request

### Added
- Ability to insert your user defined fields or override the trackid
- Url method to Payment.php
- KnetTransactionCreated event

## [v1.1.8 (2019-12-3)](https://github.com/asciisd/knet/compare/v1.1.7...v1.1.8)
### Added
- Exception to `knet` controller to show errors that comes from provider

## [v1.1.7 (2019-11-29)](https://github.com/asciisd/knet/compare/v1.1.6...v1.1.7)
### Added
- Pending status as initial status
### Changed
- README.md file

## [v1.1.6 (2019-11-28)](https://github.com/asciisd/knet/compare/v1.1.5...v1.1.6)
### Changed
- redirect_url on the `config` file and controller

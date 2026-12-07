# Security Policy

## Supported versions

| Version | Supported |
|---------|-----------|
| 1.x     | ✅        |

## Reporting a vulnerability

Please **do not** open a public issue for security problems.

Report privately through GitHub:
[Security → Report a vulnerability](https://github.com/ogzcnozdmr/captcher/security/advisories/new).

Please include the affected version, a description of the issue and, if possible, steps to reproduce.
You can expect an initial response within 7 days. Once a fix is released, the advisory will be
published and the reporter credited unless they prefer to stay anonymous.

## Deployment notes

This package only generates and verifies challenges; how they are stored is up to your application.

- **Concurrent verification.** `Captcha::verify()` reads, compares and then removes/updates a challenge
  through separate `StoreInterface` calls. With a shared store (e.g. `Psr16Store` on a shared cache),
  concurrent requests for the same challenge id can each get a guess before it is removed. Serialise
  verification per challenge id (e.g. a cache lock) or implement a store that claims challenges atomically.
  The default `SessionStore` with PHP's file-based sessions is not affected, because sessions are locked.
- **Secret.** When using a shared store, pass a `secret` to `Captcha` so that read access to the store
  does not reveal answers.
- **Defence in depth.** Image CAPTCHAs can be solved by modern OCR and solving services. Combine them with
  rate limiting and other signals on the endpoints that use them.

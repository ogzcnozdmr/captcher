# Captcher

[![CI](https://github.com/ogzcnozdmr/captcher/actions/workflows/ci.yml/badge.svg)](https://github.com/ogzcnozdmr/captcher/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/ogzcnozdmr/captcher.svg)](https://packagist.org/packages/ogzcnozdmr/captcher)
[![License](https://img.shields.io/packagist/l/ogzcnozdmr/captcher.svg)](LICENSE)

A framework-agnostic, secure image CAPTCHA **generator** and **validator** for PHP 8.1+.

- 🔐 **Secure by default** — CSPRNG codes, only an HMAC of the answer is stored, constant-time comparison, single-use challenges, TTL, attempt limits.
- 🖼 **Hard-to-OCR images** — TrueType glyphs with random rotation/size/colour, sine-wave distortion, crossing curves and noise. Fonts bundled.
- 🧩 **Pluggable** — swap the store (session, PSR-16 cache, your own), renderer, code generator or clock.
- 🗂 **Multiple challenges per user** — several tabs or forms can be open at once.
- 📦 **Lightweight** — only `ext-gd` and `psr/clock`.

## Installation

```bash
composer require ogzcnozdmr/captcher
```

Requires PHP 8.1+ and the GD extension compiled with FreeType (the default in most distributions).

## Quick start

```php
use Captcher\Captcha;

$captcha = new Captcha(); // uses the native PHP session

// 1) Render the form
$challenge = $captcha->generate();
?>
<form method="post">
    <img src="<?= $challenge->dataUri() ?>" alt="CAPTCHA">
    <input type="hidden" name="captcha_id" value="<?= $challenge->id ?>">
    <input name="captcha" autocomplete="off" required>
    <button>Send</button>
</form>
<?php

// 2) Validate the submission
if ($captcha->validate($_POST['captcha_id'] ?? null, $_POST['captcha'] ?? null)) {
    // human ✔
}
```

## Detailed verification

`verify()` tells you *why* an answer was rejected:

```php
use Captcher\VerificationStatus;

$result = $captcha->verify($id, $answer);

match ($result->status) {
    VerificationStatus::Valid    => 'OK',
    VerificationStatus::Invalid  => "Wrong code ({$result->remainingAttempts} attempts left)",
    VerificationStatus::Expired  => 'Code expired',
    VerificationStatus::NotFound => 'Unknown or already used challenge',
    VerificationStatus::Missing  => 'Please type the code',
};

if ($result->requiresNewChallenge()) {
    $challenge = $captcha->generate(); // show a new image
}
```

| Status     | Meaning                                                          | Challenge consumed |
|------------|------------------------------------------------------------------|--------------------|
| `Valid`    | Correct answer                                                   | yes                |
| `Invalid`  | Wrong answer — see `remainingAttempts`                           | when attempts hit 0 |
| `Expired`  | TTL passed                                                       | yes                |
| `NotFound` | Never issued, already used, or evicted                           | —                  |
| `Missing`  | Empty answer or malformed id                                     | no                 |

## Configuration

### Behaviour — `CaptchaConfig`

```php
use Captcher\CaptchaConfig;

$config = new CaptchaConfig(
    length: 6,                // characters in the code
    charset: CaptchaConfig::DEFAULT_CHARSET, // no look-alikes (0/O, 1/I/L...)
    ttl: 300,                 // seconds
    maxAttempts: 1,           // 1 = strictly single-use (recommended)
    caseSensitive: false,
    ignoreWhitespace: true,   // "AB 3CD" == "AB3CD"
);
```

### Appearance — `ImageOptions`

```php
use Captcher\Renderer\{GdRenderer, ImageOptions, ImageFormat, Color};

$renderer = new GdRenderer(new ImageOptions(
    width: 260,
    height: 80,
    format: ImageFormat::Webp,     // Png (default), Jpeg, Webp
    quality: 85,                   // JPEG/WebP
    fonts: ['/path/to/MyFont.ttf'],// defaults to bundled DejaVu fonts
    background: '#ffffff',
    textColors: ['#1e3a8a', Color::fromHex('#9f1239')],
    noiseDots: 4,                  // % of pixels
    noiseLines: 3,
    distortion: 1.0,               // 0 = off
    maxRotation: 22,               // degrees
    transparent: false,            // PNG/WebP only
));

$captcha = new Captcha(config: $config, renderer: $renderer);
```

## Storage

| Store         | Use case                                                   |
|---------------|------------------------------------------------------------|
| `SessionStore`| Default. Classic server-rendered apps.                     |
| `Psr16Store`  | APIs, SPAs, multiple servers — Redis/Memcached/APCu via any PSR-16 cache (`composer require psr/simple-cache`). |
| `ArrayStore`  | Tests, long-running workers.                               |

```php
use Captcher\Store\Psr16Store;

$captcha = new Captcha(
    store: new Psr16Store($cache, prefix: 'captcha_'),
    secret: $_ENV['APP_KEY'], // recommended with shared stores
);
```

Implement `Captcher\Store\StoreInterface` (`put`, `get`, `forget`) for anything else.

> **About `secret`:** stored hashes are `HMAC(answer, challengeId + secret)`. With a shared cache, set a secret so that read access to the cache does not reveal answers.

## Serving the image from an endpoint

Instead of data URIs you can stream the image (e.g. for a "reload" button):

```php
// GET /captcha?previous=<old id>
$challenge = $captcha->refresh($_GET['previous'] ?? null);

foreach ($challenge->headers() as $name => $value) {
    header("$name: $value");   // includes no-store cache headers
}
header('X-Captcha-Id: ' . $challenge->id);
echo $challenge->imageData();
```

For JSON APIs, `Challenge` is `JsonSerializable`:

```json
{ "id": "3f9c…", "image": "data:image/png;base64,…", "expires_at": "2026-01-01T12:05:00+00:00" }
```

## Framework integration (Laravel example)

```php
// AppServiceProvider::register()
$this->app->singleton(Captcha::class, fn () => new Captcha(
    store: new Psr16Store(cache()->store()),
    secret: config('app.key'),
));

// Controller
public function store(Request $request, Captcha $captcha)
{
    if (! $captcha->validate($request->input('captcha_id'), $request->input('captcha'))) {
        throw ValidationException::withMessages(['captcha' => 'The security code is incorrect.']);
    }
    // ...
}
```

## Error handling

All exceptions implement `Captcher\Exception\CaptchaException`:

- `InvalidConfigurationException` — invalid options (thrown at construction time).
- `RenderingException` — GD missing, unsupported format, unreadable font.
- `StorageException` — session could not be started.

## Security notes

- Always validate on the server; the image alone is not protection.
- Keep `maxAttempts` low (1–3). Each wrong answer is counted, and the challenge is destroyed afterwards.
- Combine with rate limiting on your form endpoint for best results.

## Development

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan (level max)
```

## License

MIT — see [LICENSE](LICENSE). Bundled DejaVu fonts are under their own [license](resources/fonts/LICENSE).

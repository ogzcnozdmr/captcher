<?php

/**
 * Minimal end-to-end example. Run from the package root:
 *   php -S localhost:8000 examples/form.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Captcher\Captcha;

session_start();
$captcha = new Captcha();

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $captcha->verify($_POST['captcha_id'] ?? null, $_POST['captcha'] ?? null);
    $message = $result->isValid() ? 'Doğru! ✅' : 'Hatalı: ' . $result->status->value;
}

$challenge = $captcha->generate();
?>
<!doctype html>
<meta charset="utf-8">
<title>Captcher demo</title>
<?php if ($message): ?><p><?= htmlspecialchars($message) ?></p><?php endif; ?>
<form method="post">
    <img src="<?= $challenge->dataUri() ?>" alt="CAPTCHA" width="220" height="70"><br>
    <input type="hidden" name="captcha_id" value="<?= htmlspecialchars($challenge->id) ?>">
    <input name="captcha" autocomplete="off" required>
    <button>Gönder</button>
</form>

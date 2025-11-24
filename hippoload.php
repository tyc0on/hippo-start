<?php
// hippoload.php
declare(strict_types=1);

require __DIR__ . '/hippo.php';

$examples = [
    [
        'id'          => 'welcome_prompt',
        'title'       => 'Welcome Prompt',
        'prompt'      => 'You are a helpful assistant that specialises in prompt engineering. Help the user refine their prompts.',
        'description' => 'Generic meta-prompt for helping users improve their prompts.',
        'tags'        => ['meta', 'helper'],
    ],
    [
        'id'          => 'code_review',
        'title'       => 'Code Review Prompt',
        'prompt'      => 'You are a senior engineer. Review the following code for correctness, security, and maintainability.',
        'description' => 'Used for code review scenarios.',
        'tags'        => ['code', 'review'],
    ],
    [
        'id'          => 'marketing_copy',
        'title'       => 'Marketing Copy Prompt',
        'prompt'      => 'You are a copywriter. Write clear, punchy marketing copy in a friendly but professional tone.',
        'description' => 'Seed example for marketing content.',
        'tags'        => ['marketing', 'copy'],
    ],
];

$loaded = 0;
$error  = null;

try {
    foreach ($examples as $ex) {
        hippo_store_example($ex);
        $loaded++;
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>hippo-start: load examples</title>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; padding: 2rem; }
        .ok   { color: #065f46; }
        .err  { color: #b91c1c; }
        a     { color: #2563eb; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<h1>hippo-start: Load Examples</h1>

<?php if ($error): ?>
    <p class="err"><strong>Failed to load examples:</strong> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php else: ?>
    <p class="ok"><strong>Loaded <?= (int)$loaded ?> example(s)</strong> into
        bucket <code><?= htmlspecialchars(getenv('SPACES_BUCKET') ?: '', ENT_QUOTES, 'UTF-8') ?></code>
        under prefix <code><?= htmlspecialchars(hippo_prefix() . 'examples/', ENT_QUOTES, 'UTF-8') ?></code>.
    </p>
<?php endif; ?>

<p><a href="/">Go to index.php</a></p>
</body>
</html>

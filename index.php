<?php
// index.php
declare(strict_types=1);

require __DIR__ . '/hippo.php';

$examples = [];
$error    = null;

try {
    $examples = hippo_list_examples();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>hippo-start: index</title>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; padding: 2rem; }
        h1 { margin-bottom: 1rem; }
        .error { color: #b91c1c; margin-bottom: 1rem; }
        .empty { color: #4b5563; margin-bottom: 1rem; }
        .card {
            border: 1px solid #e5e7eb;
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .card-title { font-weight: 600; margin-bottom: 0.25rem; }
        .card-id { font-size: 0.8rem; color: #6b7280; margin-bottom: 0.5rem; }
        .card-prompt { white-space: pre-wrap; font-family: system-ui, sans-serif; }
        .tags { margin-top: 0.5rem; font-size: 0.8rem; color: #4b5563; }
        .tags span {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 999px;
            padding: 0.1rem 0.5rem;
            margin-right: 0.25rem;
        }
        a { color: #2563eb; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<h1>hippo-start</h1>

<p>
    PHP server is running on <code><?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? '', ENT_QUOTES, 'UTF-8') ?></code>.
</p>
<p>
    Go health endpoint (from <code>hippo-api.go</code>): 
    <code>GET /health</code> on port <code>8080</code> inside the container.
</p>

<hr>

<?php if ($error): ?>
    <div class="error">
        <strong>Configuration error:</strong>
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php elseif (empty($examples)): ?>
    <div class="empty">
        No examples found in Spaces yet.<br>
        Visit <a href="/hippoload.php">/hippoload.php</a> once to seed some example prompts.
    </div>
<?php else: ?>
    <p>Found <?= count($examples) ?> example(s) in your Space.</p>
    <?php foreach ($examples as $ex): ?>
        <div class="card">
            <div class="card-title">
                <?= htmlspecialchars($ex['title'] ?? '(untitled)', ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="card-id">
                id: <code><?= htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8') ?></code>
            </div>
            <?php if (!empty($ex['description'])): ?>
                <div class="card-desc">
                    <?= htmlspecialchars($ex['description'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($ex['prompt'])): ?>
                <pre class="card-prompt"><?= htmlspecialchars($ex['prompt'], ENT_QUOTES, 'UTF-8') ?></pre>
            <?php endif; ?>
            <?php if (!empty($ex['tags']) && is_array($ex['tags'])): ?>
                <div class="tags">
                    <?php foreach ($ex['tags'] as $tag): ?>
                        <span><?= htmlspecialchars((string)$tag, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>

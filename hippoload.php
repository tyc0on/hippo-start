<?php
// hippoload.php
declare(strict_types=1);

require __DIR__ . '/hippo.php';

$examples = [];
$tags = ['code', 'writing', 'marketing', 'social-media', 'seo', 'technical', 'creative', 'business', 'email'];

for ($i = 1; $i <= 50; $i++) {
    $selected_tags = array_rand(array_flip($tags), rand(1, 3));
    if (is_string($selected_tags)) {
        $selected_tags = [$selected_tags];
    }
    $examples[] = [
        'id'          => 'example_' . $i,
        'title'       => 'Example Title ' . $i,
        'prompt'      => 'This is the prompt for example ' . $i . '. It is designed to be a test case.',
        'description' => 'A descriptive text for example ' . $i . '. This will help in searching.',
        'tags'        => $selected_tags,
    ];
}

// Add some more specific examples
$examples[] = [
    'id'          => 'social_media_post',
    'title'       => 'Social Media Post',
    'prompt'      => 'Write a captivating social media post about our new product launch.',
    'description' => 'An example prompt for generating social media content.',
    'tags'        => ['social-media', 'marketing'],
];
$examples[] = [
    'id'          => 'blog_post_idea',
    'title'       => 'Blog Post Idea',
    'prompt'      => 'Generate 5 blog post ideas for a tech startup.',
    'description' => 'A prompt to brainstorm blog post ideas.',
    'tags'        => ['writing', 'seo'],
];

$loaded = 0;
$cached = 0;
$error  = null;

try {
    foreach ($examples as $ex) {
        hippo_store_example($ex);
        $loaded++;
    }

    $all_examples = hippo_list_examples();
    $cache_file = __DIR__ . '/examples.json';
    $json_data = json_encode($all_examples, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($json_data === false) {
        throw new RuntimeException('Failed to JSON-encode examples.');
    }

    file_put_contents($cache_file, $json_data);
    $cached = count($all_examples);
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
    <p class="ok"><strong>Cached <?= (int)$cached ?> example(s)</strong> to <code>examples.json</code>.</p>
<?php endif; ?>

<p><a href="/">Go to index.php</a></p>
</body>
</html>

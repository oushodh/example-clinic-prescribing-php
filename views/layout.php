<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= $e($title) ?> | My clinic</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="/app.css">
    <script src="/search.js" defer></script>
    <script src="/prescription.js" defer></script>
</head>
<body>
    <a class="skip" href="#main">Skip to the page</a>
    <header class="top">
        <div class="wrap">
            <a class="name" href="/">My clinic</a>
            <nav aria-label="Main">
                <a href="/">Prescriptions</a>
                <a href="/new">New prescription</a>
            </nav>
        </div>
    </header>
    <main id="main" class="wrap">
        <?php if (!$hasKey): ?>
            <p class="notice">Set <code>OUSHODH_API_KEY</code> in <code>.env</code>, then start again. Get a free key: <a href="https://app.oushodh.dev/keys">https://app.oushodh.dev/keys</a></p>
        <?php endif ?>
        <?= $content ?>
    </main>
    <footer class="wrap">Medicine details come from <a href="https://oushodh.dev">Oushodh</a>. Not medical advice: the data describes medicines.</footer>
</body>
</html>

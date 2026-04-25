<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= base_url() ?>">
    <title>React Demo — SSAU</title>
    <style>
        body { margin: 0; background: #fff; color: #212529; }
    </style>

    <?php if (!empty($devMode)): ?>
        <!-- Vite dev server -->
        <script type="module" src="http://localhost:5173/@vite/client"></script>
        <script type="module" src="http://localhost:5173/main.jsx"></script>
    <?php else: ?>
        <!-- Production build -->
        <?php foreach ($viteAssets['css'] as $css): ?>
            <link rel="stylesheet" href="<?= esc($css) ?>">
        <?php endforeach; ?>
        <script type="module" src="<?= esc($viteAssets['js']) ?>"></script>
    <?php endif; ?>
</head>
<body>
    <div id="react-root"></div>
</body>
</html>

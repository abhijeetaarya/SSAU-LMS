<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= esc($title ?? 'Error') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="card border-0 shadow-sm">
                    <div class="card-body py-5">
                        <i class="fa-solid fa-circle-exclamation text-danger mb-3" style="font-size:3rem;"></i>
                        <h4 class="fw-bold mb-2"><?= esc($title) ?></h4>
                        <p class="text-muted"><?= esc($message) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

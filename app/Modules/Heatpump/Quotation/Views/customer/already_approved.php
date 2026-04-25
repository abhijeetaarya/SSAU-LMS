<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation Approved</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
</head>
<body style="background:#f1f5f9">
<div class="d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="text-center" style="max-width:400px">
        <i class="fas fa-check-circle text-success" style="font-size:4rem"></i>
        <h3 class="fw-bold mt-3">Quotation Already Approved</h3>
        <p class="text-muted">
            This quotation was approved on <strong><?= esc($lead['approved_on'] ?? '') ?></strong>.
        </p>
        <p class="text-muted small">If you need any changes, please contact us.</p>
    </div>
</div>
</body>
</html>

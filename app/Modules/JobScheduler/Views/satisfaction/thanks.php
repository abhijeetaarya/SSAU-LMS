<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thank You</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body{font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f1f5f9;margin:0;display:flex;align-items:center;justify-content:center;min-height:100vh}
        .thanks-card{background:#fff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,.06);padding:40px;text-align:center;max-width:460px;width:90%}
        .thanks-icon{font-size:3rem;color:#22c55e;margin-bottom:12px}
        .thanks-title{font-size:1.2rem;font-weight:800;color:#1e293b;margin-bottom:8px}
        .thanks-msg{font-size:.88rem;color:#64748b;line-height:1.6}
    </style>
</head>
<body>
<div class="thanks-card">
    <?php if (!empty($alreadySubmitted)): ?>
    <div class="thanks-icon"><i class="fa-solid fa-circle-info" style="color:#3b82f6"></i></div>
    <div class="thanks-title">Already Submitted</div>
    <div class="thanks-msg">This customer satisfaction form has already been submitted. Thank you!</div>
    <?php else: ?>
    <div class="thanks-icon"><i class="fa-solid fa-circle-check"></i></div>
    <div class="thanks-title">Thank You!</div>
    <div class="thanks-msg">Your customer satisfaction form has been submitted successfully. We appreciate your feedback and look forward to serving you again.</div>
    <?php endif; ?>
</div>
</body>
</html>

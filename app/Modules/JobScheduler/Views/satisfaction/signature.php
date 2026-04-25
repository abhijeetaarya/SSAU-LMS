<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Customer Signature</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        html,body{height:100%;overflow:hidden}
        body{background:#f1f5f9;display:flex;flex-direction:column;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif}

        .sig-toolbar{
            background:#0d3b66;padding:10px 16px;
            display:flex;align-items:center;gap:8px;flex-wrap:wrap;
            flex-shrink:0;
        }
        .sig-toolbar .btn{font-size:.8rem;padding:7px 16px;border-radius:8px;font-weight:600}
        @media(max-width:480px){
            .sig-toolbar{padding:8px 10px}
            .sig-toolbar .btn{font-size:.72rem;padding:6px 10px}
        }

        .sig-body{
            flex:1;display:flex;flex-direction:column;
            align-items:center;justify-content:center;
            padding:16px;min-height:0;
        }
        .sig-instruction{
            font-size:.9rem;color:#64748b;margin-bottom:12px;text-align:center;
            flex-shrink:0;
        }
        @media(max-width:480px){.sig-instruction{font-size:.78rem;margin-bottom:8px}}

        .sig-canvas-wrap{
            background:#fff;border:2px solid #cbd5e1;border-radius:14px;
            box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden;
            width:100%;max-width:800px;flex:1;min-height:0;
            display:flex;position:relative;
        }
        #sigCanvas{
            width:100%;height:100%;display:block;
            touch-action:none;cursor:crosshair;
        }
        .sig-hint{
            position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
            color:#e2e8f0;font-size:1.2rem;font-weight:600;pointer-events:none;
            text-align:center;
        }
        @media(max-width:480px){.sig-hint{font-size:.9rem}}
    </style>
</head>
<body>

<div class="sig-toolbar">
    <a href="<?= site_url('customer-satisfaction/' . esc($encId)) ?>" class="btn btn-outline-light"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
    <div class="ms-auto d-flex gap-2">
        <button class="btn btn-outline-warning" id="btnClear"><i class="fa-solid fa-eraser me-1"></i>Clear</button>
        <button class="btn btn-success" id="btnSave"><i class="fa-solid fa-check me-1"></i>Save</button>
    </div>
</div>

<div class="sig-body">
    <div class="sig-instruction">Please sign below using your finger or stylus</div>
    <div class="sig-canvas-wrap">
        <div class="sig-hint" id="sigHint"><i class="fa-solid fa-pen-nib d-block mb-2" style="font-size:2rem;opacity:.5"></i>Sign here</div>
        <canvas id="sigCanvas"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
var canvas = document.getElementById('sigCanvas');
var wrapper = canvas.parentElement;
var hint = document.getElementById('sigHint');

function resizeCanvas(){
    var ratio = Math.max(window.devicePixelRatio || 1, 1);
    var w = wrapper.offsetWidth;
    var h = wrapper.offsetHeight;
    canvas.width = w * ratio;
    canvas.height = h * ratio;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
    canvas.getContext('2d').scale(ratio, ratio);
}

// Initial resize after layout settles
setTimeout(resizeCanvas, 50);
window.addEventListener('resize', function(){ setTimeout(resizeCanvas, 50); });

var signaturePad = new SignaturePad(canvas, {
    backgroundColor: 'rgb(255,255,255)',
    penColor: 'rgb(0,0,0)',
    minWidth: 1.5,
    maxWidth: 3.5
});

// Hide hint on first stroke
signaturePad.addEventListener('beginStroke', function(){
    if(hint) hint.style.display = 'none';
});

document.getElementById('btnClear').addEventListener('click', function(){
    signaturePad.clear();
    if(hint) hint.style.display = '';
});

document.getElementById('btnSave').addEventListener('click', function(){
    if(signaturePad.isEmpty()){
        alert('Please sign before saving.');
        return;
    }
    var btn = this;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    var dataUrl = signaturePad.toDataURL('image/png');
    fetch('<?= site_url('customer-satisfaction/save-signature') ?>', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'lead_id=<?= $leadId ?>&image=' + encodeURIComponent(dataUrl)
    })
    .then(function(r){ return r.json(); })
    .then(function(res){
        if(res.error === 'No'){
            window.location.href = '<?= site_url('customer-satisfaction/' . esc($encId)) ?>';
        } else {
            alert(res.message || 'Save failed.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check me-1"></i>Save';
        }
    })
    .catch(function(){
        alert('Network error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check me-1"></i>Save';
    });
});
</script>
</body>
</html>

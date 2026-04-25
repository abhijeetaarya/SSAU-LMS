<!-- Signature Pad Fragment (loaded inside modal via AJAX — no extend/section) -->
<?php
    $padLeadId  = $lead_id ?? 0;
    $signFrom   = $sign_from ?? 'packed_by';
    $label      = ($signFrom === 'packed_by') ? 'Packed By' : 'Received By';
    $nameInputId = ($signFrom === 'packed_by') ? 'packedByName' : 'receivedByName';
?>

<div id="signaturePadContainer">
    <p class="text-muted small mb-2">
        <i class="fas fa-info-circle me-1"></i> Draw your signature in the box below for <strong><?php echo esc($label); ?></strong>.
    </p>

    <div class="border rounded bg-white mb-3" style="position:relative;">
        <canvas id="signatureCanvas" width="460" height="200" style="width:100%;height:200px;cursor:crosshair;display:block;"></canvas>
    </div>

    <div class="d-flex justify-content-between">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearSignature">
            <i class="fas fa-eraser me-1"></i> Clear
        </button>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                <i class="fas fa-times me-1"></i> Cancel
            </button>
            <button type="button" class="btn btn-sm btn-primary" id="btnSaveSignature">
                <i class="fas fa-check me-1"></i> Save Signature
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
(function () {
    'use strict';

    var canvas = document.getElementById('signatureCanvas');
    var signaturePad = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 1,
        maxWidth: 2.5
    });

    /* Resize canvas for high-DPI screens */
    function resizeCanvas() {
        var ratio = Math.max(window.devicePixelRatio || 1, 1);
        var rect  = canvas.getBoundingClientRect();
        canvas.width  = rect.width * ratio;
        canvas.height = rect.height * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        signaturePad.clear();
    }
    resizeCanvas();

    /* Clear button */
    document.getElementById('btnClearSignature').addEventListener('click', function () {
        signaturePad.clear();
    });

    /* Save button */
    document.getElementById('btnSaveSignature').addEventListener('click', function () {
        if (signaturePad.isEmpty()) {
            if (typeof INV !== 'undefined') {
                INV.toast('Please provide a signature before saving.', 'warning');
            } else {
                alert('Please provide a signature before saving.');
            }
            return;
        }

        var signData = signaturePad.toDataURL('image/png');
        var signName = $('#<?php echo $nameInputId; ?>').val() || '';
        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving...';

        INV.post("<?php echo site_url('inventory/packingslip/save-signature'); ?>", {
            sign:      signData,
            lead_id:   <?php echo (int) $padLeadId; ?>,
            sign_from: '<?php echo esc($signFrom); ?>',
            sign_name: signName
        }, {
            success: function (res) {
                if (res.error === 'No') {
                    INV.toast(res.msg || 'Signature saved.', 'success');
                    location.reload();
                } else {
                    INV.toast(res.msg || 'Failed to save signature.', 'error');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check me-1"></i> Save Signature';
                }
            },
            error: function () {
                INV.toast('An error occurred.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check me-1"></i> Save Signature';
            }
        });
    });

})();
</script>

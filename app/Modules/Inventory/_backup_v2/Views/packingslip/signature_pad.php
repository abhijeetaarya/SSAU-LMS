<?php
/**
 * Signature Pad HTML partial - returned via AJAX.
 * Variables: $type ('packed_by' or 'received_by'), $leadId
 */
$typeLabel = ($type === 'packed_by') ? 'Packed By' : 'Received By';
?>
<div class="signature-pad-wrapper" data-type="<?= esc($type) ?>" data-lead-id="<?= (int) $leadId ?>">
    <div class="mb-3">
        <label class="form-label fw-semibold"><?= esc($typeLabel) ?> Name <span class="text-danger">*</span></label>
        <input type="text" class="form-control form-control-sm sig-name-input"
               placeholder="Enter name" value="" required />
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Signature</label>
        <div style="border:1px solid #d1d5db; border-radius:8px; background:#fff; position:relative;">
            <canvas class="sig-canvas" width="460" height="180"
                    style="width:100%; height:180px; display:block; border-radius:8px; touch-action:none;"></canvas>
        </div>
        <small class="text-muted">Draw your signature above using mouse or touch.</small>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <button type="button" class="btn btn-sm btn-outline-secondary btn-sig-clear">
            <i class="fa fa-eraser me-1"></i> Clear
        </button>
        <button type="button" class="btn btn-sm btn-primary btn-sig-save">
            <i class="fa fa-check me-1"></i> Save Signature
        </button>
    </div>
</div>

<script>
(function(){
    // Initialize signature_pad on the canvas
    var wrapper = document.querySelector('.signature-pad-wrapper');
    var canvas  = wrapper.querySelector('.sig-canvas');

    // Resize canvas for HiDPI displays
    var ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width  = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    canvas.getContext('2d').scale(ratio, ratio);

    if (typeof SignaturePad === 'undefined') {
        console.error('signature_pad.js library not loaded');
        return;
    }

    var signaturePad = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 0.5,
        maxWidth: 2.5
    });

    // Clear button
    wrapper.querySelector('.btn-sig-clear').addEventListener('click', function() {
        signaturePad.clear();
    });

    // Save button
    wrapper.querySelector('.btn-sig-save').addEventListener('click', function() {
        var nameInput = wrapper.querySelector('.sig-name-input');
        var name = nameInput.value.trim();
        var type = wrapper.getAttribute('data-type');
        var leadId = wrapper.getAttribute('data-lead-id');

        if (!name) {
            nameInput.classList.add('is-invalid');
            nameInput.focus();
            return;
        }
        nameInput.classList.remove('is-invalid');

        if (signaturePad.isEmpty()) {
            alert('Please provide a signature.');
            return;
        }

        var signatureData = signaturePad.toDataURL('image/png');

        // Trigger custom event for parent JS to handle save
        var event = new CustomEvent('signatureSave', {
            detail: {
                type: type,
                leadId: leadId,
                name: name,
                signature: signatureData
            }
        });
        document.dispatchEvent(event);
    });
})();
</script>

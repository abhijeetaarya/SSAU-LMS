/**
 * Inventory - Packing Slip JS
 * Auto-save, signature pad, file upload, PDF generation
 */
(function () {
    'use strict';

    var packedBySigned   = false;
    var receivedBySigned = false;

    $(document).ready(function () {

        // ── Check Existing Signatures ───────────────────────
        if ($('#packedBySignPreview img').length) packedBySigned = true;
        if ($('#receivedBySignPreview img').length) receivedBySigned = true;
        updateGenerateButton();

        // ── Auto-Save Form Data on Blur ─────────────────────
        function saveFormData(callback) {
            var data = {
                lead_id:     leadId,
                pickup_from: $('#pickupFrom').val(),
                remarks:     $('#psRemarks').val(),
                packed_by:   $('#packedByName').val(),
                received_by: $('#receivedByName').val()
            };

            INV.post(saveDataUrl, data, {
                success: function (res) {
                    if (callback) callback(res);
                }
            });
        }

        $('#pickupFrom, #packedByName, #receivedByName, #psRemarks').on('blur', function () {
            saveFormData();
        });

        // ── Signature Modal ─────────────────────────────────
        $(document).on('click', '.inv-sign-preview', function () {
            if (!canSign) return;

            var type = $(this).data('type');

            INV.post(signatureModalUrl, { type: type, lead_id: leadId }, {
                success: function (res) {
                    if (res.error === 'No' && res.html) {
                        $('#signatureModalBody').html(res.html);
                        $('#signatureModalTitle').text(
                            type === 'packed_by' ? 'Packed By Signature' : 'Received By Signature'
                        );

                        var modal = new bootstrap.Modal(document.getElementById('signatureModal'));
                        modal.show();

                        $('#signatureModal').one('shown.bs.modal', function () {
                            initSignaturePad(type);
                        });
                    }
                }
            });
        });

        function initSignaturePad(type) {
            var canvas = document.getElementById('signatureCanvas');
            if (!canvas) return;

            // HiDPI scaling
            var ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width  = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext('2d').scale(ratio, ratio);

            var signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgb(255, 255, 255)',
                penColor: 'rgb(0, 0, 0)'
            });

            // Clear
            $(document).off('click.signClear').on('click.signClear', '#btnClearSign', function () {
                signaturePad.clear();
            });

            // Save
            $(document).off('click.signSave').on('click.signSave', '#btnSaveSign', function () {
                if (signaturePad.isEmpty()) {
                    INV.toast('Please provide a signature.', 'warning');
                    return;
                }

                var name = $('#signName').val().trim();
                if (!name) {
                    INV.toast('Please enter the name.', 'warning');
                    $('#signName').focus();
                    return;
                }

                var dataUrl = signaturePad.toDataURL('image/png');
                var $btn = $(this);
                INV.btnLoading($btn, true);

                INV.post(saveSignatureUrl, {
                    lead_id:   leadId,
                    type:      type,
                    signature: dataUrl,
                    name:      name
                }, {
                    success: function (res) {
                        if (res.error === 'No') {
                            INV.toast('Signature saved.', 'success');

                            var $preview = type === 'packed_by'
                                ? $('#packedBySignPreview')
                                : $('#receivedBySignPreview');

                            $preview.html('<img src="' + res.url + '" alt="Signature" />');

                            if (type === 'packed_by') {
                                $('#packedByName').val(name);
                                packedBySigned = true;
                            } else {
                                $('#receivedByName').val(name);
                                receivedBySigned = true;
                            }

                            updateGenerateButton();
                            bootstrap.Modal.getInstance(document.getElementById('signatureModal')).hide();
                        } else {
                            INV.toast(res.msg || 'Failed to save signature.', 'error');
                        }
                    },
                    complete: function () {
                        INV.btnLoading($btn, false);
                    }
                });
            });
        }

        function updateGenerateButton() {
            var ready = packedBySigned && receivedBySigned;
            $('#btnGenerate').prop('disabled', !ready);
        }

        // ── File Upload ─────────────────────────────────────
        var $dropZone = $('#fileDropZone');

        $dropZone.on('click', function () {
            $('#fileInput').trigger('click');
        });

        $dropZone.on('dragover dragenter', function (e) {
            e.preventDefault();
            $(this).addClass('dragover');
        }).on('dragleave drop', function (e) {
            e.preventDefault();
            $(this).removeClass('dragover');
        }).on('drop', function (e) {
            var dt = e.originalEvent.dataTransfer;
            if (dt && dt.files.length) {
                $('#fileInput')[0].files = dt.files;
                $('#fileInput').trigger('change');
            }
        });

        $('#fileInput').on('change', function () {
            var files = this.files;
            if (!files.length) return;

            var formData = new FormData();
            formData.append('lead_id', leadId);
            for (var i = 0; i < files.length; i++) {
                formData.append('files[]', files[i]);
            }

            INV.postForm(uploadFilesUrl, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Files uploaded.', 'success');

                        var $list = $('#existingFilesList');
                        if (!$list.length) {
                            $list = $('<div id="existingFilesList" class="mb-3"><label class="inv-lbl">Uploaded Files</label></div>');
                            $dropZone.before($list);
                        }

                        (res.files || []).forEach(function (f) {
                            var html = '<div class="d-flex align-items-center gap-2 p-2 rounded mb-1" style="background:#f3f4f6;" data-file-id="' + f.id + '">'
                                + '<i class="fa fa-file text-muted"></i>'
                                + '<a href="' + f.fileurl + '" target="_blank" class="text-decoration-none small flex-grow-1">' + f.filename + '</a>'
                                + '<span class="btn-remove-file text-danger" role="button" data-id="' + f.id + '" title="Remove"><i class="fa fa-times-circle"></i></span>'
                                + '</div>';
                            $list.append(html);
                        });
                    } else {
                        INV.toast(res.msg || 'Upload failed.', 'error');
                    }
                },
                complete: function () {
                    $('#fileInput').val('');
                }
            });
        });

        // Delete file
        $(document).on('click', '.btn-remove-file', function () {
            var fileId = $(this).data('id');
            var $item  = $(this).closest('[data-file-id]');

            INV.confirm('Delete this file?', function () {
                INV.post(deleteFileUrl + '/' + fileId + '/delete', {}, {
                    success: function (res) {
                        if (res.error === 'No') {
                            $item.fadeOut(300, function () { $(this).remove(); });
                            INV.toast('File deleted.', 'success');
                        } else {
                            INV.toast(res.msg || 'Could not delete file.', 'error');
                        }
                    }
                });
            });
        });

        // ── Generate Packing Slip PDF ───────────────────────
        $('#btnGenerate').on('click', function () {
            INV.confirm('Generate packing slip PDF, email to installer, and finalize?', function () {
                saveFormData(function () {
                    var $btn = $('#btnGenerate');
                    INV.btnLoading($btn, true);

                    INV.post(generateUrl, {}, {
                        success: function (res) {
                            if (res.error === 'No') {
                                INV.toast(res.msg || 'Packing slip generated.', 'success');
                                if (res.pdf_url) {
                                    window.open(res.pdf_url, '_blank');
                                }
                                setTimeout(function () {
                                    window.location.href = allocatedUrl;
                                }, 2000);
                            } else {
                                INV.toast(res.msg || 'Generation failed.', 'error');
                            }
                        },
                        complete: function () {
                            INV.btnLoading($btn, false);
                        }
                    });
                });
            });
        });
    });
})();

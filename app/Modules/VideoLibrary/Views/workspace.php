<?php $this->extend('template/index'); ?>

<?php $this->section('content'); ?>
<?php
$pageTitle = $pageTitle ?? 'Video Workspace';
$routeBase = $routeBase ?? 'video-upload';
$sourceType = $sourceType ?? 'upload';
$showDownload = !empty($showDownload);
$leadMode = !empty($leadMode);
$leadId = (int) ($leadId ?? 0);
$docTypes = is_array($docTypes ?? null) ? $docTypes : [];
$baseUrl = rtrim(base_url(), '/');
?>
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row g-4">
        <div class="<?= $leadMode ? 'col-12' : 'col-lg-7' ?>">
            <div class="card shadow-sm border-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1"><?= esc($pageTitle) ?></h4>
                        <p class="text-muted mb-0">
                            <?= $leadMode ? 'Capture or upload a lead video and save it to the document repository.' : 'Capture, preview, and save videos directly to the shared video library.' ?>
                        </p>
                    </div>
                    <span class="badge bg-label-primary text-uppercase"><?= esc($sourceType) ?></span>
                </div>
                <div class="card-body">
                    <div class="alert alert-info small" id="videoNotice">
                        Allow browser permission for camera, microphone, or screen sharing before recording.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" id="videoTitle" placeholder="Enter a title">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description</label>
                            <input type="text" class="form-control" id="videoDescription" placeholder="Short description">
                        </div>
                        <?php if ($leadMode): ?>
                        <div class="col-md-6">
                            <label class="form-label">Document Type</label>
                            <select class="form-select" id="leadDocType">
                                <option value="">Select document type</option>
                                <?php foreach ($docTypes as $doc): ?>
                                <option value="<?= (int) ($doc['id'] ?? 0) ?>"><?= esc($doc['name'] ?? '') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <?php if ($sourceType === 'webcam'): ?>
                        <div class="col-md-6">
                            <label class="form-label">Camera</label>
                            <div class="input-group">
                                <select class="form-select" id="cameraDeviceSelect">
                                    <option value="">Default camera</option>
                                    <option value="facing:user">Front camera</option>
                                    <option value="facing:environment">Back camera</option>
                                </select>
                                <button type="button" class="btn btn-outline-secondary" id="refreshCameraBtn">Refresh</button>
                            </div>
                            <div class="form-text">Choose front or back camera on mobile, or a specific device when labels are available.</div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-lg-6">
                            <div class="border rounded p-3 h-100 bg-light-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Live Preview</strong>
                                    <span class="badge bg-label-secondary" id="captureStatus">Idle</span>
                                </div>
                                <video id="livePreview" class="w-100 rounded bg-dark" autoplay muted playsinline style="min-height:240px;"></video>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <?php if ($sourceType === 'upload'): ?>
                                    <input type="file" id="uploadVideoFile" class="form-control" accept="video/mp4,video/webm,video/quicktime">
                                    <?php else: ?>
                                    <button class="btn btn-primary" id="startCaptureBtn">Start Recording</button>
                                    <button class="btn btn-outline-danger" id="stopCaptureBtn" disabled>Stop Recording</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>Recorded Preview</strong>
                                    <span class="text-muted small" id="blobMeta">No recording yet</span>
                                </div>
                                <video id="recordedPreview" class="w-100 rounded bg-dark" controls playsinline style="min-height:240px;"></video>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <button class="btn btn-success" id="saveVideoBtn" disabled>Save Video</button>
                                    <button class="btn btn-outline-secondary" id="resetVideoBtn">Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="progress" style="height: 6px; display:none" id="videoUploadProgressWrap">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" id="videoUploadProgress" style="width:0%"></div>
                        </div>
                        <div class="small text-muted mt-2" id="videoMessage"></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$leadMode): ?>
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">Saved Videos</h5>
                    </div>
                    <button class="btn btn-sm btn-outline-secondary" id="refreshVideoListBtn">Refresh</button>
                </div>
                <div class="card-body">
                    <div id="videoListWrap" class="vstack gap-3"></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function($){
    var sourceType = <?= json_encode($sourceType) ?>;
    var routeBase = <?= json_encode($routeBase) ?>;
    var baseUrl = <?= json_encode($baseUrl) ?>;
    var leadMode = <?= $leadMode ? 'true' : 'false' ?>;
    var leadId = <?= $leadId ?>;
    var mediaRecorder = null;
    var mediaStream = null;
    var micStream = null;
    var recordedChunks = [];
    var selectedFile = null;
    var recordedBlob = null;
    var selectedCameraId = '';
    var isSwitchingCamera = false;

    function setStatus(text, klass) {
        $('#captureStatus').removeClass('bg-label-secondary bg-label-success bg-label-danger').addClass(klass || 'bg-label-secondary').text(text);
    }

    function showMessage(text, isError) {
        $('#videoMessage').text(text || '').toggleClass('text-danger', !!isError).toggleClass('text-success', !isError && !!text);
    }

    function stopStreams() {
        [mediaStream, micStream].forEach(function(stream){
            if (!stream) return;
            stream.getTracks().forEach(function(track){ track.stop(); });
        });
        mediaStream = null;
        micStream = null;
        $('#livePreview').get(0).srcObject = null;
    }

    function resetWorkspace() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
        stopStreams();
        recordedChunks = [];
        selectedFile = null;
        recordedBlob = null;
        $('#recordedPreview').attr('src', '');
        $('#blobMeta').text('No recording yet');
        $('#saveVideoBtn').prop('disabled', true);
        $('#stopCaptureBtn').prop('disabled', true);
        $('#startCaptureBtn').prop('disabled', false);
        $('#uploadVideoFile').val('');
        setStatus('Idle', 'bg-label-secondary');
        showMessage('', false);
    }

    async function loadCameraDevices() {
        if (sourceType !== 'webcam' || !navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return;
        }

        try {
            var devices = await navigator.mediaDevices.enumerateDevices();
            var cameras = devices.filter(function(device){ return device.kind === 'videoinput'; });
            var current = selectedCameraId || $('#cameraDeviceSelect').val() || '';
            var options = [
                '<option value="">Default camera</option>',
                '<option value="facing:user"' + (current === 'facing:user' ? ' selected' : '') + '>Front camera</option>',
                '<option value="facing:environment"' + (current === 'facing:environment' ? ' selected' : '') + '>Back camera</option>'
            ];
            cameras.forEach(function(camera, index){
                var label = camera.label || ('Camera ' + (index + 1));
                var selected = current && current === camera.deviceId ? ' selected' : '';
                options.push('<option value="' + camera.deviceId + '"' + selected + '>' + $('<div>').text(label).html() + '</option>');
            });
            $('#cameraDeviceSelect').html(options.join(''));
        } catch (error) {
            showMessage(error.message || 'Unable to list cameras.', true);
        }
    }

    function webcamVideoConstraints() {
        if (!selectedCameraId) {
            return true;
        }

        if (selectedCameraId.indexOf('facing:') === 0) {
            return {
                facingMode: selectedCameraId.replace('facing:', '')
            };
        }

        return {
            deviceId: { exact: selectedCameraId }
        };
    }

    async function switchWebcamTrack(cameraId) {
        if (sourceType !== 'webcam') {
            return;
        }

        selectedCameraId = cameraId || '';

        try {
            isSwitchingCamera = true;
            var replacementStream = await navigator.mediaDevices.getUserMedia({
                video: webcamVideoConstraints(),
                audio: false
            });
            var newTrack = replacementStream.getVideoTracks()[0] || null;
            if (!newTrack) {
                throw new Error('Selected camera is not available.');
            }

            if (mediaStream) {
                mediaStream.getVideoTracks().forEach(function(track){
                    mediaStream.removeTrack(track);
                    track.stop();
                });
                mediaStream.addTrack(newTrack);
                $('#livePreview').get(0).srcObject = mediaStream;
            } else {
                mediaStream = replacementStream;
                $('#livePreview').get(0).srcObject = mediaStream;
            }

            setStatus(mediaRecorder && mediaRecorder.state !== 'inactive' ? 'Recording' : 'Camera ready', mediaRecorder && mediaRecorder.state !== 'inactive' ? 'bg-label-danger' : 'bg-label-success');
            showMessage('Camera switched successfully.', false);
        } catch (error) {
            showMessage(error.message || 'Unable to switch camera.', true);
        } finally {
            isSwitchingCamera = false;
        }
    }

    function updateRecordedPreview(blob, label) {
        recordedBlob = blob;
        selectedFile = new File([blob], 'recording.' + (blob.type.indexOf('mp4') !== -1 ? 'mp4' : 'webm'), {type: blob.type});
        $('#recordedPreview').attr('src', URL.createObjectURL(blob));
        $('#blobMeta').text(label);
        $('#saveVideoBtn').prop('disabled', false);
    }

    async function startCapture() {
        showMessage('', false);
        try {
            recordedChunks = [];
            if (sourceType === 'webcam') {
                mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: webcamVideoConstraints(),
                    audio: true
                });
                $('#livePreview').get(0).srcObject = mediaStream;
                await loadCameraDevices();
            } else if (sourceType === 'screen') {
                mediaStream = await navigator.mediaDevices.getDisplayMedia({video: true, audio: true});
                micStream = await navigator.mediaDevices.getUserMedia({audio: true});
                var tracks = [];
                mediaStream.getVideoTracks().forEach(function(track){ tracks.push(track); });
                mediaStream.getAudioTracks().forEach(function(track){ tracks.push(track); });
                micStream.getAudioTracks().forEach(function(track){ tracks.push(track); });
                mediaStream = new MediaStream(tracks);
                $('#livePreview').get(0).srcObject = mediaStream;
            } else {
                return;
            }

            mediaRecorder = new MediaRecorder(mediaStream);
            mediaRecorder.ondataavailable = function(event){
                if (event.data && event.data.size > 0) {
                    recordedChunks.push(event.data);
                }
            };
            mediaRecorder.onstop = function(){
                var blob = new Blob(recordedChunks, {type: recordedChunks[0] ? recordedChunks[0].type : 'video/webm'});
                updateRecordedPreview(blob, 'Ready to upload (' + Math.round(blob.size / 1024) + ' KB)');
                stopStreams();
                $('#stopCaptureBtn').prop('disabled', true);
                $('#startCaptureBtn').prop('disabled', false);
                setStatus('Recorded', 'bg-label-success');
            };
            mediaRecorder.start(300);
            $('#stopCaptureBtn').prop('disabled', false);
            $('#startCaptureBtn').prop('disabled', true);
            setStatus('Recording', 'bg-label-danger');
        } catch (error) {
            stopStreams();
            showMessage(error.message || 'Unable to start recording.', true);
            setStatus('Permission needed', 'bg-label-danger');
        }
    }

    function stopCapture() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
    }

    function buildPayload() {
        var formData = new FormData();
        formData.append('title', $('#videoTitle').val().trim());
        formData.append('description', $('#videoDescription').val().trim());
        formData.append('source_type', sourceType);
        if (leadMode) {
            formData.append('lead_id', leadId);
            formData.append('doc_type', $('#leadDocType').val());
        }
        formData.append('video_file', selectedFile);
        return formData;
    }

    function renderList(items) {
        var $wrap = $('#videoListWrap');
        if (!$wrap.length) return;
        if (!items.length) {
            $wrap.html('<div class="text-muted small">No videos saved yet.</div>');
            return;
        }

        var html = items.map(function(item){
            var title = item.title || item.filename;
            var description = item.description || 'No description';
            var uploadedOn = item.uploaded_on || '';
            var downloadBtn = <?= $showDownload ? 'true' : 'false' ?> ? '<a class="btn btn-sm btn-outline-primary" href="' + baseUrl + '/' + routeBase + '/download/' + item.id + '">Download</a>' : '';
            return '' +
                '<div class="border rounded p-3">' +
                    '<div class="ratio ratio-16x9 mb-2"><video class="rounded" controls src="' + (item.fileurl || '') + '"></video></div>' +
                    '<div class="d-flex justify-content-between gap-2 align-items-start">' +
                        '<div>' +
                            '<div class="fw-semibold">' + $('<div>').text(title).html() + '</div>' +
                            '<div class="small text-muted">' + $('<div>').text(description).html() + '</div>' +
                            '<div class="small text-muted mt-1">' + $('<div>').text(uploadedOn).html() + '</div>' +
                        '</div>' +
                        '<div class="d-flex gap-2">' +
                            downloadBtn +
                            '<button class="btn btn-sm btn-outline-danger js-delete-video" data-id="' + item.id + '">Delete</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        });
        $wrap.html(html.join(''));
    }

    function loadList() {
        if (leadMode) return;
        $.getJSON(baseUrl + '/' + routeBase + '/list', function(response){
            renderList(response.items || []);
        });
    }

    function saveVideo() {
        if (!selectedFile) {
            showMessage('Please record or choose a video file first.', true);
            return;
        }
        if (leadMode && !$('#leadDocType').val()) {
            showMessage('Please choose a document type.', true);
            return;
        }

        var $barWrap = $('#videoUploadProgressWrap');
        var $bar = $('#videoUploadProgress');
        $barWrap.show();
        $bar.css('width', '0%');
        showMessage('Uploading video...', false);

        $.ajax({
            url: leadMode ? (baseUrl + '/salesform-video/save') : (baseUrl + '/' + routeBase + '/save'),
            method: 'POST',
            data: buildPayload(),
            processData: false,
            contentType: false,
            dataType: 'json',
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(event){
                    if (event.lengthComputable) {
                        $bar.css('width', Math.round((event.loaded / event.total) * 100) + '%');
                    }
                });
                return xhr;
            },
            success: function(response) {
                if ((response.error || 'Yes') === 'No') {
                    showMessage(response.message || 'Video saved successfully.', false);
                    if (leadMode && window.opener && typeof window.opener.loadSection === 'function') {
                        window.opener.loadSection('document_reposetory');
                    }
                    resetWorkspace();
                    loadList();
                } else {
                    showMessage(response.message || 'Unable to save video.', true);
                }
            },
            error: function() {
                showMessage('Unable to upload video.', true);
            },
            complete: function() {
                $barWrap.hide();
            }
        });
    }

    $(document).on('click', '#startCaptureBtn', function(){ startCapture(); });
    $(document).on('click', '#stopCaptureBtn', function(){ stopCapture(); });
    $(document).on('click', '#saveVideoBtn', function(){ saveVideo(); });
    $(document).on('click', '#resetVideoBtn', function(){ resetWorkspace(); });
    $(document).on('change', '#uploadVideoFile', function(){
        var file = this.files && this.files[0] ? this.files[0] : null;
        if (!file) return;
        selectedFile = file;
        recordedBlob = file;
        $('#recordedPreview').attr('src', URL.createObjectURL(file));
        $('#blobMeta').text(file.name + ' (' + Math.round(file.size / 1024) + ' KB)');
        $('#saveVideoBtn').prop('disabled', false);
        setStatus('File selected', 'bg-label-success');
    });
    $(document).on('click', '#refreshVideoListBtn', function(){ loadList(); });
    $(document).on('click', '#refreshCameraBtn', function(){ loadCameraDevices(); });
    $(document).on('change', '#cameraDeviceSelect', async function(){
        var cameraId = $(this).val() || '';
        selectedCameraId = cameraId;
        if (isSwitchingCamera) {
            return;
        }
        if (sourceType === 'webcam' && mediaStream) {
            await switchWebcamTrack(cameraId);
        }
    });
    $(document).on('click', '.js-delete-video', function(){
        var id = $(this).data('id');
        $.post(baseUrl + '/' + routeBase + '/delete', {id: id}, function(response){
            if ((response.error || 'Yes') === 'No') {
                loadList();
            } else {
                showMessage(response.message || 'Unable to delete video.', true);
            }
        }, 'json');
    });

    resetWorkspace();
    loadCameraDevices();
    loadList();
})(jQuery);
</script>
<?php $this->endSection(); ?>

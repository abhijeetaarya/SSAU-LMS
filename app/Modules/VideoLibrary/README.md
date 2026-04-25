# Video Modules Setup Guide

1. Run the migration:
   - `php spark migrate`

2. Confirm `S3Service` is configured in `app-setting/info/1` with valid bucket, region, key, and secret.

3. Ensure the browser page is served over HTTPS or from localhost so camera, microphone, and screen recording APIs are allowed.

4. Standalone modules:
   - `webcam-video`
   - `video-upload`
   - `screen-recording`

5. Salesform lead video flow:
   - Open a lead
   - Go to `Document Repository`
   - Use `Webcam Video`, `Upload Video`, or `Screen Video`
   - Select a permitted document type before saving

6. Storage behavior:
   - Standalone videos go to `tbl_video_library`
   - Lead-linked videos go to `tbl_leads_files`
   - All video files upload to S3

7. Notes:
   - Supported formats: `webm`, `mp4`, `mov`
   - Max file size: `100 MB`
   - Screen recorder Quick Link opens the standalone common recorder and does not auto-attach videos to leads

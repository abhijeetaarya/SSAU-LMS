<?php

namespace Modules\WebcamVideo\Controllers;

use Modules\VideoLibrary\Controllers\BaseVideoModuleController;

class WebcamVideoController extends BaseVideoModuleController
{
    protected string $sourceType = 'webcam';
    protected string $pageTitle = 'Webcam Video Recorder';
    protected string $routeBase = 'webcam-video';
}

<?php

namespace Modules\ScreenRecording\Controllers;

use Modules\VideoLibrary\Controllers\BaseVideoModuleController;

class ScreenRecordingController extends BaseVideoModuleController
{
    protected string $sourceType = 'screen';
    protected string $pageTitle = 'Screen Recording';
    protected string $routeBase = 'screen-recording';
}

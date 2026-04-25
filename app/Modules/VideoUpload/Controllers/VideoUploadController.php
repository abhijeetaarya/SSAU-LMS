<?php

namespace Modules\VideoUpload\Controllers;

use Modules\VideoLibrary\Controllers\BaseVideoModuleController;

class VideoUploadController extends BaseVideoModuleController
{
    protected string $sourceType = 'upload';
    protected string $pageTitle = 'Video Upload Library';
    protected string $routeBase = 'video-upload';
    protected bool $showDownload = true;
}

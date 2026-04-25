<?php

namespace Modules\VideoLibrary\Models;

use App\Models\BaseModel;

class VideoLibraryModel extends BaseModel
{
    protected $table = 'tbl_video_library';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected bool $autoUserstamp = false;

    protected $allowedFields = [
        'title',
        'description',
        'source_type',
        'mime_type',
        'file_size',
        'filename',
        'filepath',
        'fileurl',
        'uploaded_by',
        'uploaded_on',
        'status',
    ];
}

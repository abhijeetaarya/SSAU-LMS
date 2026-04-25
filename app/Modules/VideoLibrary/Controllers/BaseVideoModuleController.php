<?php

namespace Modules\VideoLibrary\Controllers;

use App\Controllers\BaseController;
use App\Services\VideoLibraryService;

abstract class BaseVideoModuleController extends BaseController
{
    protected string $sourceType = 'upload';
    protected string $pageTitle = 'Video Library';
    protected string $routeBase = 'video-upload';
    protected bool $showDownload = false;

    protected function service(): VideoLibraryService
    {
        return new VideoLibraryService($this->db, service('s3'));
    }

    public function index()
    {
        $this->data['pageTitle'] = $this->pageTitle;
        $this->data['routeBase'] = $this->routeBase;
        $this->data['sourceType'] = $this->sourceType;
        $this->data['showDownload'] = $this->showDownload;
        $this->data['leadMode'] = false;
        return view('\Modules\VideoLibrary\Views\workspace', $this->data);
    }

    public function list()
    {
        return $this->response->setJSON([
            'error' => 'No',
            'items' => $this->service()->listStandaloneVideos((int) user_id(), $this->sourceType),
        ]);
    }

    public function save()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        $result = $this->service()->saveStandaloneVideo([
            'title' => (string) $this->request->getPost('title'),
            'description' => (string) $this->request->getPost('description'),
            'source_type' => $this->sourceType,
        ], $this->request->getFile('video_file'), (int) user_id());

        return $this->response->setJSON($result);
    }

    public function delete()
    {
        if ($resp = $this->isAjaxCall()) {
            return $resp;
        }

        return $this->response->setJSON(
            $this->service()->deleteStandaloneVideo((int) $this->request->getPost('id'), (int) user_id())
        );
    }

    public function download(int $id)
    {
        $row = $this->service()->getStandaloneVideo($id, (int) user_id());
        if (!$row || empty($row['fileurl'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Video not found.');
        }

        return redirect()->to((string) $row['fileurl']);
    }
}

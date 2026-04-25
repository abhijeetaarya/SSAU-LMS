<?php

namespace Modules\Salesform\Controllers;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class ImageGallery extends SalesformController
{
    protected $service;

    /** @var int[]|null */
    private $cachedGroupIds = null;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->service = service('imageGallery');
    }

    /**
     * Returns current user group IDs (Shield compatible).
     */
    private function groupIds(): array
    {
        if ($this->cachedGroupIds !== null) {
            return $this->cachedGroupIds;
        }

        $userId = (int) user_id();
        if ($userId <= 0) {
            return $this->cachedGroupIds = [];
        }
		
        try {
           
			$rows = $this->db->table('auth_groups_users AS agu')
				->select('g.id AS group_id')
				->join('groups AS g', 'g.name = agu.group')
				->where('agu.user_id', $userId)
				->get()
				->getResultArray();
			
            $ids = [];
            foreach ($rows as $r) {
                $gid = (int)($r['group_id'] ?? 0);
                if ($gid > 0) $ids[] = $gid;
            }

            return $this->cachedGroupIds = array_values(array_unique($ids));
        } catch (\Throwable $e) {
            return $this->cachedGroupIds = [];
        }
    }

    public function index(int $leadId, ?int $sid = null)
    {
        $userId  = (int) user_id();
        $sidUsed = $this->service->effectiveSid($sid, $leadId);
		
        $allFolders = $this->service->listFoldersForLead($leadId, $sidUsed, $userId, $this->groupIds());
		
		$folders = [];
		foreach ($allFolders as $f) {
			if (!empty($f['_perm']['view'])) {
				$folders[] = $f;
			}
		}
		
		$data = [
            'leadId'  => $leadId,
            'sid'     => (int) $sidUsed,
            'folders' => $folders,
        ];
		
		$this->data['phptojs'] = $this->phptojs->put($data);
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
        return view('Modules\Salesform\Views\image_gallery\index', array_merge($this->data, $data));
    }

    public function ajaxFolder(int $leadId, int $sid = 0, int $folderId = 0)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['error'=>'Yes','msg'=>'Bad request']);
        }

        $userId  = (int) user_id();
        $sidUsed = $this->service->effectiveSid($sid ?: null, $leadId);

        $resp = $this->service->listImages($folderId, $userId, $this->groupIds(), $leadId, $sidUsed);
        if (($resp['error'] ?? 'Yes') === 'Yes') {
            return $this->response->setStatusCode(403)->setJSON($resp);
        }

        $rows = $resp['rows'] ?? [];
        foreach ($rows as &$r) {
            $imgId = (int)($r['id'] ?? 0);
            $r['_download'] = site_url('salesform/image-gallery/download/'.$imgId);
            $r['_delete']   = site_url('salesform/image-gallery/delete/'.$imgId);
        }
        unset($r);

        return $this->response->setJSON([
            'error'  => 'No',
            'folder' => $resp['folder'] ?? [],
            'perm'   => $resp['perm'] ?? [],
            'rows'   => $rows
        ]);
    }

    public function folder(int $leadId, int $sid = 0, int $folderId = 0)
    {
        $userId  = (int) user_id();
        $sidUsed = $this->service->effectiveSid($sid ?: null, $leadId);

        $resp = $this->service->listImages($folderId, $userId, $this->groupIds(), $leadId, $sidUsed);
        if (($resp['error'] ?? 'Yes') === 'Yes') {
            return $this->response->setStatusCode(403)->setBody($resp['msg'] ?? 'Access denied');
        }

        return view('Modules\Salesform\Views\image_gallery\folder', array_merge($this->data, [
            'leadId'   => $leadId,
            'sid'      => (int) $sidUsed,
            'folder'   => $resp['folder'] ?? [],
            'folderId' => $folderId,
            'rows'     => $resp['rows'] ?? [],
            'perm'     => $resp['perm'] ?? [],
        ]));
    }

    public function upload(int $leadId, int $sid = 0, int $folderId = 0)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error'=>'Yes','msg'=>'Invalid request']);
        }

        $userId  = (int) user_id();
        $sidUsed = $this->service->effectiveSid($sid ?: null, $leadId);

        $files = $this->request->getFiles();
        $imgs  = $files['images'] ?? [];
        if (!is_array($imgs)) $imgs = [$imgs];

        $resp = $this->service->uploadImages($folderId, $userId, $this->groupIds(), $imgs, $leadId, $sidUsed);
        return $this->response->setJSON($resp);
    }

    public function download(int $imageId)
    {
        $userId = (int) user_id();
        $resp   = $this->service->getDownloadUrl($imageId, $userId, $this->groupIds());

        if (($resp['error'] ?? 'Yes') === 'Yes') {
            return $this->response->setStatusCode(403)->setBody($resp['msg'] ?? 'Access denied');
        }

        return redirect()->to((string)($resp['url'] ?? ''));
    }

    public function delete(int $imageId)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error'=>'Yes','msg'=>'Invalid request']);
        }

        $userId = (int) user_id();
        $resp = $this->service->deleteImage($imageId, $userId, $this->groupIds());
        return $this->response->setJSON($resp);
    }
}

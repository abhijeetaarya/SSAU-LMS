<?php

namespace Modules\Users\Controllers;

use App\Controllers\BaseController;

class UiPrefsController extends BaseController
{
    public function save()
    {
        $userId = auth()->id(); // Shield
        $key    = $this->request->getPost('key');
        $value  = $this->request->getPost('value'); // string/json

        if (!$userId || !$key) {
            return $this->response->setJSON(['status' => false, 'msg' => 'Invalid'])->setStatusCode(400);
        }

        $this->db->table('user_ui_prefs')->upsert([
			'user_id'    => $userId,
			'pref_key'   => $key,
			'pref_value' => $value,
			'updated_at' => date('Y-m-d H:i:s'),
		]);

        return $this->response->setJSON(['status' => true]);
    }

    public function get()
    {
        $userId = auth()->id();
        $keys   = (array) $this->request->getGet('keys');

        if (!$userId) return $this->response->setJSON([]);

        $rows = $this->db->table('user_ui_prefs')
            ->select('pref_key, pref_value')
            ->where('user_id', $userId)
            ->whereIn('pref_key', $keys ?: ['__none__'])
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) $out[$r['pref_key']] = $r['pref_value'];

        return $this->response->setJSON($out);
    }
}

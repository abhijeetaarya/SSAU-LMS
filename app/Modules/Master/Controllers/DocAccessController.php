<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\DocAccess\DocCatModel;
use Modules\Master\Models\DocAccess\DocCatGroupAclModel;
use Modules\Master\Models\DocAccess\DocCatUserAclModel;

/**
 * Document Category Access Manager
 *
 * - Category-wise: manage per-category permissions per Shield group + per-user overrides
 * - Group-wise (matrix): manage permissions for all categories for a selected group
 * - User-wise (matrix): manage per-user overrides across categories
 * - Effective access: explain how a user's access is calculated
 *
 * Notes:
 * - "superadmin" and "manager" are treated as full-access roles.
 * - User overrides are blocked for privileged users (to avoid confusion / bypassing defaults).
 */
class DocAccessController extends BaseController
{
    /** groups with full access (cannot be edited) */
    protected array $lockedGroups = ['superadmin', 'manager'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /* -------------------------------------------------------------------------
     * Helpers
     * ---------------------------------------------------------------------- */

    /**
     * Basic guard so only privileged groups can access this manager UI.
     * (If you already use route-filters, you can remove this.)
     */
    protected function guard(): ?ResponseInterface
    {
        $uid = (int) user_id();
        if (!$uid) {
            return redirect()->to(site_url('login'));
        }

        // If you prefer, swap with Shield helper in_groups().
        $groups = $this->db->table('auth_groups_users')
            ->select('`group`')
            ->where('user_id', $uid)
            ->get()->getResultArray();

        $userGroups = array_map(static fn($r) => (string) $r['group'], $groups);

        $allowed = ['superadmin', 'manager', 'admin'];
        foreach ($userGroups as $g) {
            if (in_array($g, $allowed, true)) {
                return null;
            }
        }

        return $this->response->setStatusCode(403)->setBody('Forbidden');
    }

    protected function json(bool $ok, string $message, array $extra = []): ResponseInterface
    {
        return $this->response->setJSON(array_merge([
            'error'     => $ok ? 'No' : 'Yes',
            'message'   => $message,
            'csrf_hash' => csrf_hash(),
        ], $extra));
    }

    protected function requirePost(): ?ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->json(false, 'Invalid request method');
        }
        return null;
    }

    protected function isLockedGroup(string $group): bool
    {
        return in_array($group, $this->lockedGroups, true);
    }

    /* -------------------------------------------------------------------------
     * Category-wise
     * ---------------------------------------------------------------------- */

    public function index()
    {
        if ($resp = $this->guard()) { return $resp; }

        $catModel = new DocCatModel();

        $catId = (int) ($this->request->getGet('cat_id') ?? 0);
        $cats  = $catModel->activeList();

        if (!$catId && !empty($cats)) {
            $catId = (int) $cats[0]['id'];
        }

        $groups = $this->db->table('groups')
            ->select('display_name as name')
            ->orderBy('display_name', 'asc')
            ->get()->getResultArray();

        $groups = array_map(static fn($r) => (string) $r['name'], $groups);

        // Group ACL map: [group => row]
        $groupAclMap = [];
        if ($catId) {
            $groupRows = $this->db->table('tbl_doc_cat_group_acl')
                ->where('cat_id', $catId)
                ->get()->getResultArray();
            foreach ($groupRows as $r) {
                $groupAclMap[(string) $r['group']] = $r;
            }
        }

        // User overrides for category
        $userAclRows = [];
        if ($catId) {
            $userAclRows = $this->db->table('tbl_doc_cat_user_acl a')
                ->select('a.*, u.username')
                ->join('users u', 'u.id = a.user_id', 'left')
                ->where('a.cat_id', $catId)
                ->orderBy('a.id', 'desc')
                ->get()->getResultArray();
        }

        return view('Modules\Master\Views\doc_access\index', array_merge( $this->data, [
            'cats'        => $cats,
            'catId'       => $catId,
            'groups'      => $groups,
            'lockedGroups'=> $this->lockedGroups,
            'groupAclMap' => $groupAclMap,
            'userAclRows' => $userAclRows,
        ]));
    }

    public function saveGroupAcl()
    {
        if ($resp = $this->guard()) { return $resp; }
        if ($resp = $this->requirePost()) { return $resp; }

        $catId = (int) $this->request->getPost('cat_id');
        if (!$catId) return $this->json(false, 'Missing cat_id');

        $group = trim((string) $this->request->getPost('group'));
        if ($group === '') return $this->json(false, 'Missing group');

        if ($this->isLockedGroup($group)) {
            return $this->json(false, 'This group has full access by default and cannot be modified.');
        }

        $flags = [
            'can_view'   => ((int) $this->request->getPost('can_view') === 1),
            'can_upload' => ((int) $this->request->getPost('can_upload') === 1),
            'can_delete' => ((int) $this->request->getPost('can_delete') === 1),
        ];

        $m  = new DocCatGroupAclModel();
        $ok = $m->upsertRow($catId, $group, $flags);

        return $this->json($ok, $ok ? 'Group permissions saved.' : 'Failed to save.');
    }

    public function saveUserAcl()
    {
        if ($resp = $this->guard()) { return $resp; }
        if ($resp = $this->requirePost()) { return $resp; }

        $catId  = (int) $this->request->getPost('cat_id');
        $userId = (int) $this->request->getPost('user_id');
        $mode   = (string) $this->request->getPost('mode');

        if (!$catId || !$userId) {
            return $this->json(false, 'Missing cat_id or user_id');
        }

        if (!in_array($mode, ['allow', 'deny'], true)) {
            $mode = 'allow';
        }

        // Block overrides for privileged users (superadmin/manager)
        $uGroups = $this->db->table('auth_groups_users')
            ->select('`group`')
            ->where('user_id', $userId)
            ->get()->getResultArray();

        foreach ($uGroups as $r) {
            if ($this->isLockedGroup((string) $r['group'])) {
                return $this->json(false, 'This user belongs to a privileged group. Overrides are disabled.');
            }
        }

        $flags = [
            'can_view'   => ((int) $this->request->getPost('can_view') === 1),
            'can_upload' => ((int) $this->request->getPost('can_upload') === 1),
            'can_delete' => ((int) $this->request->getPost('can_delete') === 1),
        ];

        $m  = new DocCatUserAclModel();
        $ok = $m->upsertRow($catId, $userId, $mode, $flags);

        return $this->json($ok, $ok ? 'User override saved.' : 'Failed to save.');
    }

    public function deleteUserAcl()
    {
        if ($resp = $this->guard()) { return $resp; }
        if ($resp = $this->requirePost()) { return $resp; }

        $id = (int) $this->request->getPost('id');
        if (!$id) return $this->json(false, 'Missing id');

        $m = new DocCatUserAclModel();
        $ok = $m->delete($id);

        return $this->json($ok, $ok ? 'Override removed.' : 'Failed to remove.');
    }

    public function searchUsers()
    {
        if ($resp = $this->guard()) { return $resp; }

        $q = trim((string) $this->request->getGet('q'));
        if (strlen($q) < 2) return $this->response->setJSON([]);

        $rows = $this->db->table('users_list')
            ->select('id, alias_name as username, email')
            ->groupStart()
                ->like('username', $q)
                ->orLike('email', $q)
            ->groupEnd()
            ->limit(12)
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $uid = (int) $r['id'];
            $groups = $this->db->table('auth_groups_users')->select('`group`')->where('user_id', $uid)->get()->getResultArray();
            $glist = array_map(static fn($x) => (string) $x['group'], $groups);

            $label = trim((string)($r['username'] ?? ''));
            $email = trim((string)($r['email'] ?? ''));
            $text  = $label . ($email ? ' · ' . $email : '');

            $out[] = [
                'id'     => $uid,
                'text'   => $text,
                'groups' => $glist,
            ];
        }

        return $this->response->setJSON($out);
    }

    /* -------------------------------------------------------------------------
     * Group-wise matrix
     * ---------------------------------------------------------------------- */

    public function groupMatrix()
    {
        if ($resp = $this->guard()) { return $resp; }

        $catModel = new DocCatModel();
        $cats     = $catModel->activeList();

        $group = trim((string) $this->request->getGet('group'));

        $groups = $this->db->table('groups')
            ->select('name')
            ->orderBy('name', 'asc')
            ->get()->getResultArray();
        $groups = array_map(static fn($r) => (string) $r['name'], $groups);

        $rows = [];
        if ($group !== '') {
            $rows = $this->db->table('tbl_doc_cat_group_acl')
                ->where('`group`', $group)
                ->get()->getResultArray();
        }
        $map = [];
        foreach ($rows as $r) $map[(int) $r['cat_id']] = $r;

        return view('Modules\Master\Views\doc_access\group_matrix', array_merge( $this->data,[
            'cats'         => $cats,
            'groups'       => $groups,
            'group'        => $group,
            'lockedGroups' => $this->lockedGroups,
            'aclMap'       => $map,
        ]));
    }

    public function saveGroupMatrix()
{
    if ($resp = $this->guard()) { return $resp; }
    if ($resp = $this->requirePost()) { return $resp; }

    $group = trim((string) $this->request->getPost('group'));
    if ($group === '') {
        return $this->json(false, 'Missing group');
    }

    if ($this->isLockedGroup($group)) {
        return $this->json(false, 'This group has full access by default and cannot be modified.');
    }

    // 🔥 Load ALL categories from DB instead of trusting cat_id[]
    $db = db_connect();
    $cats = $db->table('tbl_doc_cat')
               ->select('id')
               ->orderBy('id', 'ASC')
               ->get()
               ->getResultArray();

    if (!$cats) {
        return $this->json(false, 'No categories found.');
    }

    $acl = new DocCatGroupAclModel();

    foreach ($cats as $c) {
        $catId = (int)$c['id'];

        // Read values based on checkbox name
        $flags = [
            'can_view'   => ((int)$this->request->getPost('view_'   . $catId) === 1),
            'can_upload' => ((int)$this->request->getPost('upload_' . $catId) === 1),
            'can_delete' => ((int)$this->request->getPost('delete_' . $catId) === 1),
        ];

        // Upsert row
        $acl->upsertRow($catId, $group, $flags);
    }

    return $this->json(true, 'Saved.');
}

    /* -------------------------------------------------------------------------
     * User-wise matrix (override across categories)
     * ---------------------------------------------------------------------- */

    public function userMatrix()
    {
        if ($resp = $this->guard()) { return $resp; }

        $catModel = new DocCatModel();
        $cats     = $catModel->activeList();

        $userId = (int) ($this->request->getGet('user_id') ?? 0);
        $userLabel = '';
        $groups = [];

        if ($userId) {
            $u = $this->db->table('users_list')->select('id, alias_name as username, email')->where('id', $userId)->get()->getRowArray();
            if ($u) {
                $userLabel = trim(($u['username'] ?? '') . (($u['email'] ?? '') ? ' · ' . $u['email'] : ''));
            }

            $g = $this->db->table('auth_groups_users')->select('`group`')->where('user_id', $userId)->get()->getResultArray();
            $groups = array_map(static fn($r) => (string) $r['group'], $g);
        }

        $rows = [];
        if ($userId) {
            $rows = $this->db->table('tbl_doc_cat_user_acl')
                ->where('user_id', $userId)
                ->get()->getResultArray();
        }
        $map = [];
        foreach ($rows as $r) $map[(int) $r['cat_id']] = $r;

        return view('Modules\Master\Views\doc_access\user_matrix', array_merge( $this->data,[
            'cats'      => $cats,
            'userId'    => $userId,
            'userLabel' => $userLabel,
            'groups'    => $groups,
            'lockedGroups' => $this->lockedGroups,
            'aclMap'    => $map,
        ]));
    }

    public function saveUserMatrix()
    {
        if ($resp = $this->guard()) { return $resp; }
        if ($resp = $this->requirePost()) { return $resp; }

        $userId = (int) $this->request->getPost('user_id');
        if (!$userId) return $this->json(false, 'Missing user_id');

        // Block overrides for privileged users (superadmin/manager)
        $uGroups = $this->db->table('auth_groups_users')->select('`group`')->where('user_id', $userId)->get()->getResultArray();
        foreach ($uGroups as $r) {
            if ($this->isLockedGroup((string) $r['group'])) {
                return $this->json(false, 'This user belongs to a privileged group. Overrides are disabled.');
            }
        }

        $catIds = $this->request->getPost('cat_id');
        if (!is_array($catIds) || empty($catIds)) {
            return $this->json(false, 'No categories provided.');
        }

        $m = new DocCatUserAclModel();

        foreach ($catIds as $catId) {
            $catId = (int) $catId;
            $mode  = (string) $this->request->getPost('mode_' . $catId);
            if (!in_array($mode, ['allow', 'deny', 'none'], true)) $mode = 'none';

            if ($mode === 'none') {
                $m->where(['cat_id' => $catId, 'user_id' => $userId])->delete();
                continue;
            }

            $flags = [
                'can_view'   => ((int) $this->request->getPost('view_' . $catId) === 1),
                'can_upload' => ((int) $this->request->getPost('upload_' . $catId) === 1),
                'can_delete' => ((int) $this->request->getPost('delete_' . $catId) === 1),
            ];

            $m->upsertRow($catId, $userId, $mode, $flags);
        }

        return $this->json(true, 'Saved.');
    }

    /* -------------------------------------------------------------------------
     * Effective access explain
     * ---------------------------------------------------------------------- */

    public function effectiveAccess()
    {
        if ($resp = $this->guard()) { return $resp; }

        $catModel = new DocCatModel();
        $cats     = $catModel->activeList();

        $userId = (int) ($this->request->getGet('user_id') ?? 0);

        $userLabel = '';
        $groups    = [];

        if ($userId) {
            $u = $this->db->table('users_list')->select('id, alias_name as username, email')->where('id', $userId)->get()->getRowArray();
            if ($u) {
                $userLabel = trim(($u['username'] ?? '') . (($u['email'] ?? '') ? ' · ' . $u['email'] : ''));
            }

            $g = $this->db->table('auth_groups_users')->select('`group`')->where('user_id', $userId)->get()->getResultArray();
            $groups = array_map(static fn($r) => (string) $r['group'], $g);
        }

        $fullAccess = false;
        foreach ($groups as $g) {
            if ($this->isLockedGroup($g)) { $fullAccess = true; break; }
        }

        $explain = [];
        if ($userId) {
            foreach ($cats as $c) {
                $cid = (int) $c['id'];

                if ($fullAccess) {
                    $explain[$cid] = [
                        'view' => true, 'upload' => true, 'delete' => true,
                        'why'  => 'Privileged role: full access',
                    ];
                    continue;
                }

                $userRow = $this->db->table('tbl_doc_cat_user_acl')
                    ->where(['cat_id' => $cid, 'user_id' => $userId, 'status' => 1])
                    ->get()->getRowArray();

                if ($userRow) {
                    $mode = (string) $userRow['mode'];
                    $can = [
                        'view'   => ((int)$userRow['can_view'] === 1),
                        'upload' => ((int)$userRow['can_upload'] === 1),
                        'delete' => ((int)$userRow['can_delete'] === 1),
                    ];

                    if ($mode === 'deny') {
                        $explain[$cid] = [
                            'view' => false, 'upload' => false, 'delete' => false,
                            'why'  => 'User override: deny',
                        ];
                    } else {
                        $explain[$cid] = [
                            'view' => $can['view'],
                            'upload' => $can['upload'],
                            'delete' => $can['delete'],
                            'why'  => 'User override: allow',
                        ];
                    }
                    continue;
                }

                // group ACL (OR merge)
                $perm = ['view' => false, 'upload' => false, 'delete' => false];
                $why  = 'No rules matched';
                if (!empty($groups)) {
                    $rows = $this->db->table('tbl_doc_cat_group_acl')
                        ->where('cat_id', $cid)
                        ->whereIn('`group`', $groups)
                        ->get()->getResultArray();

                    if (!empty($rows)) {
                        foreach ($rows as $r) {
                            if ((int)$r['can_view'] === 1)   $perm['view'] = true;
                            if ((int)$r['can_upload'] === 1) $perm['upload'] = true;
                            if ((int)$r['can_delete'] === 1) $perm['delete'] = true;
                        }
                        $why = 'Group ACL';
                    } else {
                        $why = 'No group ACL row';
                    }
                } else {
                    $why = 'User has no groups';
                }

                $explain[$cid] = $perm + ['why' => $why];
            }
        }

        return view('Modules\Master\Views\doc_access\effective_access', array_merge( $this->data,[
            'cats'      => $cats,
            'userId'    => $userId,
            'userLabel' => $userLabel,
            'groups'    => $groups,
            'lockedGroups' => $this->lockedGroups,
            'explain'   => $explain,
        ]));
    }
}

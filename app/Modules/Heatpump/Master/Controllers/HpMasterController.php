<?php

namespace Modules\Heatpump\Master\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Hermawan\DataTables\DataTable;
use Config\HpMasterMeta;

/**
 * Generic CRUD controller for HP master data.
 * Driven by HpMasterMeta config — no per-table controllers needed.
 */
class HpMasterController extends HpBaseController
{
    protected HpMasterMeta $meta;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->meta = config(HpMasterMeta::class);
    }

    /**
     * One-time sync: adds all heatpump permissions to superadmin & manager
     * in the DB-stored matrix. Visit /hp/master/sync-permissions once.
     */
    public function syncPermissions()
    {
        $acl    = new \App\Services\AclService();
        $matrix = $acl->matrix();

        // All HP permissions to grant (explicit list — Shield wildcards
        // only match first segment, so heatpump.* covers all of these)
        $hpWildcard = 'heatpump.*';

        foreach (['superadmin', 'manager'] as $group) {
            $current = $matrix[$group] ?? [];

            if (! in_array($hpWildcard, $current, true)) {
                $current[] = $hpWildcard;
            }

            $matrix[$group] = array_values(array_unique($current));
        }

        $acl->saveMatrix($matrix);

        // Also register all HP permissions in the permissions list (3-segment naming)
        $perms = $acl->permissions();
        $hpPermsList = [
            'heatpump.access'            => 'Can access the Heatpump application',
            'heatpump.dashboard.view'    => 'Can view the Heatpump dashboard',
            'heatpump.leads.view'        => 'Can view Heatpump leads',
            'heatpump.leads.create'      => 'Can create Heatpump leads',
            'heatpump.leads.edit'        => 'Can edit Heatpump leads',
            'heatpump.leads.delete'      => 'Can delete Heatpump leads',
            'heatpump.salesform.view'    => 'Can view Heatpump sales form',
            'heatpump.salesform.edit'    => 'Can edit Heatpump sales form',
            'heatpump.invoice.view'      => 'Can view Heatpump invoices',
            'heatpump.invoice.manage'    => 'Can manage Heatpump invoices',
            'heatpump.quotation.view'    => 'Can view Heatpump quotations',
            'heatpump.quotation.manage'  => 'Can manage Heatpump quotations',
            'heatpump.calendar.view'     => 'Can view Heatpump calendar',
            'heatpump.report.view'       => 'Can view Heatpump reports',
            'heatpump.master.manage'     => 'Can manage Heatpump settings',
            'heatpump.users.manage'      => 'Can manage Heatpump installers',
        ];

        // Remove old 2-segment HP permissions (replaced by 3-segment)
        $oldPerms = ['heatpump.dashboard', 'heatpump.leads', 'heatpump.salesform',
                      'heatpump.invoice', 'heatpump.quotation', 'heatpump.calendar',
                      'heatpump.report', 'heatpump.master', 'heatpump.users'];
        foreach ($oldPerms as $old) {
            unset($perms[$old]);
        }

        // Register 3-segment permissions
        foreach ($hpPermsList as $name => $desc) {
            $perms[$name] = $desc;
        }

        $acl->savePermissions($perms);

        return redirect()->to(base_url('hp/master'))
            ->with('message', 'Heatpump permissions synced to superadmin & manager. ' . count($hpPermsList) . ' permissions registered.');
    }

    /**
     * Master settings landing page — card grid of all master types.
     */
    public function index()
    {
        $cards = [];
        foreach ($this->meta->masters as $key => $m) {
            $cards[] = [
                'key'   => $key,
                'title' => $m['title'],
                'url'   => base_url('hp/master/' . $key),
            ];
        }

        $this->data['cards'] = $cards;
        return view('Modules\Heatpump\Master\Views\index', $this->data);
    }

    /**
     * List view for a specific master type.
     */
    public function listView(string $key)
    {
        $masterDef = $this->meta->get($key);
        if (! $masterDef) {
            return redirect()->to(base_url('hp/master'))->with('error', 'Unknown master type.');
        }

        $this->data['masterKey'] = $key;
        $this->data['masterDef'] = $masterDef;

        return view('Modules\Heatpump\Master\Views\list', $this->data);
    }

    /**
     * DataTable AJAX for a master type.
     */
    public function datatable(string $key)
    {
        $masterDef = $this->meta->get($key);
        if (! $masterDef) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Unknown']);
        }

        $builder = $this->hpDb->table($masterDef['table'])
            ->select(implode(', ', $masterDef['list']));

        $dt = DataTable::of($builder);

        // Apply display_map for human-readable values
        foreach (($masterDef['display_map'] ?? []) as $field => $mapDef) {
            if (isset($mapDef['static'])) {
                $staticMap = $mapDef['static'];
                $dt->edit($field, function ($row) use ($field, $staticMap) {
                    $val = (string) ($row->$field ?? '');
                    $label = $staticMap[$val] ?? $val;
                    $color = ($label === 'Active') ? 'success' : (($label === 'Inactive') ? 'danger' : 'secondary');
                    return '<span class="badge bg-label-' . $color . '">' . esc($label) . '</span>';
                });
            }
        }

        $dt->add('actions', function ($row) use ($masterDef) {
            $pk = $masterDef['primaryKey'];
            return [
                ['key' => 'edit',   'label' => 'Edit',   'icon' => 'icon-base fas fa-edit', 'id' => $row->$pk],
                ['key' => 'delete', 'label' => 'Delete', 'icon' => 'icon-base fas fa-trash', 'id' => $row->$pk],
            ];
        });
        $dt->add('_id', function ($row) use ($masterDef) {
            return (int) ($row->{$masterDef['primaryKey']} ?? 0);
        });

        return $dt->toJson(true);
    }

    /**
     * Save (create/update) a master record.
     */
    public function save(string $key)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $masterDef = $this->meta->get($key);
        if (! $masterDef) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Unknown master type'], 404);
        }

        $pk    = $masterDef['primaryKey'];
        $id    = (int) ($this->request->getPost($pk) ?? 0);
        $table = $masterDef['table'];

        // Build validation rules and data from field config
        $rules = [];
        $data  = [];
        foreach ($masterDef['fields'] as $field => $cfg) {
            $rules[$field] = $cfg['rules'] ?? 'permit_empty';
            $val = $this->request->getPost($field);
            $data[$field] = ($val === '' || $val === null) ? null : $val;
        }

        if (! $this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->validator->getErrors()], 422);
        }

        if ($id > 0) {
            $this->hpDb->table($table)->where($pk, $id)->update($data);
            $msg = $masterDef['title'] . ' updated.';
        } else {
            $this->hpDb->table($table)->insert($data);
            $msg = $masterDef['title'] . ' created.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
    }

    /**
     * Delete a master record.
     */
    public function delete(string $key)
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $masterDef = $this->meta->get($key);
        if (! $masterDef) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Unknown master type'], 404);
        }

        $id = (int) $this->request->getPost('id');
        $this->hpDb->table($masterDef['table'])->where($masterDef['primaryKey'], $id)->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => $masterDef['title'] . ' deleted.']);
    }
}

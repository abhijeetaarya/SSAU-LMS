<?php
namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class GalleryFolderVisibilityService
{
    protected BaseConnection $db;
    public function __construct(BaseConnection $db){ $this->db = $db; }

    /**
     * Returns folder IDs that are visible for a lead+sid based on dependency_mode + product mapping.
     *
     * - dependency_mode='none' => always visible
     * - 'any' => visible if any mapped pid exists in tbl_lead_product_detail for lead+sid
     * - 'all' => visible only if all mapped pids exist
     *
     * NOTE: If $sid is NULL => treated as 0, so product-dependent folders won't match.
     */
    public function visibleFolderIdsForLead(int $leadId, ?int $sid): array
    {
        $sid = $sid ?? 0;

        // NOTE: Uses tbl_lead_product_detail which you already have.
        // folder-product mapping: tbl_gallery_folder_product_map (folder_id, pid, status)
        // folder definition: tbl_gallery_folder (dependency_mode)

        $sql = "
            SELECT f.id
            FROM tbl_gallery_folder f
            WHERE f.status = 1
              AND (
                    f.dependency_mode = 'none'
                 OR (
                        f.dependency_mode = 'any'
                        AND EXISTS (
                            SELECT 1
                            FROM tbl_gallery_folder_product_map m
                            JOIN tbl_lead_product_detail lpd
                              ON lpd.pid = m.pid
                             AND lpd.lead_id = ?
                             AND lpd.sid = ?
                            WHERE m.folder_id = f.id
                              AND m.status = 1
                        )
                    )
                 OR (
                        f.dependency_mode = 'all'
                        AND (
                            SELECT COUNT(DISTINCT lpd2.pid)
                            FROM tbl_gallery_folder_product_map m2
                            JOIN tbl_lead_product_detail lpd2
                              ON lpd2.pid = m2.pid
                             AND lpd2.lead_id = ?
                             AND lpd2.sid = ?
                            WHERE m2.folder_id = f.id AND m2.status = 1
                        ) = (
                            SELECT COUNT(DISTINCT m3.pid)
                            FROM tbl_gallery_folder_product_map m3
                            WHERE m3.folder_id = f.id AND m3.status = 1
                        )
                    )
              )
        ";

        $rows = $this->db->query($sql, [$leadId,$sid,$leadId,$sid])->getResultArray();
        return array_map(fn($r) => (int)$r['id'], $rows);
    }
}

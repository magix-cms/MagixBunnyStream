<?php

declare(strict_types=1);

namespace Plugins\MagixBunnyStream\db;

/*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 */

use App\Backend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class BunnyStreamDb extends BaseDb
{
    public function getConfig(): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')->from('mc_bunnystream_config')->limit(1);
        return $this->executeRow($qb);
    }

    public function saveConfig(array $data): bool
    {
        $existing = $this->getConfig();
        $qb = new QueryBuilder();

        if ($existing && !empty($existing['id_bs'])) {
            $qb->update('mc_bunnystream_config', $data)
                ->where('id_bs = :id', ['id' => (int)$existing['id_bs']]);
            return $this->executeUpdate($qb);
        }

        $qb->insert('mc_bunnystream_config', $data);
        return $this->executeInsert($qb);
    }

    public function fetchVideosByItem(string $itemType, int $itemId): array
    {
        $qb = new QueryBuilder();
        $qb->select('*')
            ->from('mc_bunnystream_item')
            ->where('item_type = :type AND item_id = :id', [
                'type' => $itemType,
                'id'   => $itemId
            ])
            ->orderBy('order_bs', 'ASC');

        return $this->executeAll($qb) ?: [];
    }

    public function getVideoById(int $idVideo): array|false
    {
        $qb = new QueryBuilder();
        $qb->select('*')
            ->from('mc_bunnystream_item')
            ->where('id_bs_item = :id', ['id' => $idVideo]);

        return $this->executeRow($qb);
    }

    public function insertVideo(array $data): int|false
    {
        $qbCount = new QueryBuilder();
        $qbCount->select(['COUNT(id_bs_item) as total'])
            ->from('mc_bunnystream_item')
            ->where('item_type = :type AND item_id = :id', [
                'type' => $data['item_type'],
                'id'   => $data['item_id']
            ]);

        $countResult = $this->executeRow($qbCount);
        $data['order_bs'] = (int)($countResult['total'] ?? 0);

        $qb = new QueryBuilder();
        $qb->insert('mc_bunnystream_item', $data);

        return $this->executeInsert($qb) ? (int)$this->getLastInsertId() : false;
    }

    public function updateVideoMeta(int $idVideo, array $data): bool
    {
        $qb = new QueryBuilder();
        $qb->update('mc_bunnystream_item', $data)
            ->where('id_bs_item = :id', ['id' => $idVideo]);

        return $this->executeUpdate($qb);
    }

    public function reorderVideo(array $videoIds): bool
    {
        $success = true;
        foreach ($videoIds as $index => $id) {
            $qb = new QueryBuilder();
            $qb->update('mc_bunnystream_item', ['order_bs' => $index])
                ->where('id_bs_item = :id', ['id' => (int)$id]);

            if (!$this->executeUpdate($qb)) {
                $success = false;
            }
        }
        return $success;
    }

    public function deleteVideo(int $idVideo): bool
    {
        $qb = new QueryBuilder();
        $qb->delete('mc_bunnystream_item')->where('id_bs_item = :id', ['id' => $idVideo]);
        return $this->executeDelete($qb);
    }
}

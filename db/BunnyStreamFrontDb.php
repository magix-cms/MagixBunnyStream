<?php

declare(strict_types=1);

namespace Plugins\MagixBunnyStream\db;

/*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 */

use App\Frontend\Db\BaseDb;
use Magepattern\Component\Database\QueryBuilder;

class BunnyStreamFrontDb extends BaseDb
{
    public function getConfig(): array|false
    {
        $cache = $this->getSqlCache();
        $qb = new QueryBuilder();

        $qb->select(['library_id_bs', 'cdn_hostname_bs', 'token_key_bs', 'token_ttl_bs'])
            ->from('mc_bunnystream_config')
            ->limit(1);

        $cacheKey = $cache->generateKey($qb->getSql(), $qb->getParams(), 'magixbunnystream');

        if (($data = $cache->get($cacheKey)) !== null) {
            return $data;
        }

        $row = $this->executeRow($qb);
        $cache->set($cacheKey, $row, 86400);

        return $row;
    }

    public function getVideosByVisibility(string $itemType, int $itemId, string $visibility = 'public'): array
    {
        $cache = $this->getSqlCache();
        $qb = new QueryBuilder();

        $qb->select([
            'id_bs_item',
            'name_bs',
            'video_guid_bs',
            'thumbnail_url_bs',
            'visibility_bs',
            'status_bs'
        ])
            ->from('mc_bunnystream_item')
            ->where('item_type = :item_type', ['item_type' => $itemType])
            ->where('item_id = :item_id', ['item_id' => $itemId])
            ->where('visibility_bs = :visibility', ['visibility' => $visibility])
            ->orderBy('order_bs', 'ASC');

        $cacheKey = $cache->generateKey($qb->getSql(), $qb->getParams(), 'magixbunnystream');

        if (($data = $cache->get($cacheKey)) !== null) {
            return $data;
        }

        $results = $this->executeAll($qb) ?: [];
        $cache->set($cacheKey, $results, 86400);

        return $results;
    }
}

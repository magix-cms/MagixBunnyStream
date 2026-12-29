<?php

declare(strict_types=1);

namespace Plugins\MagixBunnyStream\src;

/*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 */

use Plugins\MagixBunnyStream\db\BunnyStreamFrontDb;
use Magepattern\Component\Tool\SmartyTool;
use App\Component\Db\PluginDb;

class FrontendController
{
    private const EMBED_BASE = 'https://player.mediadelivery.net/embed/';
    private static array $targetsCache = [];

    // ==========================================
    // 1. LAYOUT DYNAMIQUE (VIDÉOS PUBLIQUES)
    // ==========================================

    public static function renderWidget(array $params = []): string
    {
        if (empty(self::$targetsCache)) {
            $pluginDb = new PluginDb();
            self::$targetsCache = $pluginDb->getPluginTargets('MagixBunnyStream');
        }

        if (empty(self::$targetsCache)) {
            return '';
        }

        $hookName = $params['name'] ?? '';

        if ($hookName === 'displayPageBottom' && !empty(self::$targetsCache['pages'])) {
            return self::processRender($params, 'pages', 'id_pages', 'public');
        }
        if ($hookName === 'displayAboutBottom' && !empty(self::$targetsCache['about'])) {
            return self::processRender($params, 'about', 'id_about', 'public');
        }
        if ($hookName === 'displayProductExtraContent' && !empty(self::$targetsCache['product'])) {
            return self::processRender($params, 'product', 'id_product', 'public');
        }
        if ($hookName === 'displayCategoryBottom' && !empty(self::$targetsCache['category'])) {
            return self::processRender($params, 'category', 'id_cat', 'public');
        }
        if ($hookName === 'displayNewsBottom' && !empty(self::$targetsCache['news'])) {
            return self::processRender($params, 'news', 'id_news', 'public');
        }
        if ($hookName === 'displayProductPrivateVideos' && !empty(self::$targetsCache['product'])) {
            return self::processRender($params, 'product', 'id_product', 'private');
        }

        return '';
    }

    // ==========================================
    // 2. HOOK MANUEL (VIDÉOS PRIVÉES DÉBLOQUÉES)
    // ==========================================

    public static function renderPrivateVideos(array $params = []): string
    {
        if (empty(self::$targetsCache)) {
            $pluginDb = new PluginDb();
            self::$targetsCache = $pluginDb->getPluginTargets('MagixBunnyStream');
        }

        if (empty(self::$targetsCache['product'])) {
            return '';
        }

        return self::processRender($params, 'product', 'id_product', 'private');
    }

    private static function processRender(array $params, string $itemType, string $idKey, string $visibility = 'public'): string
    {
        try {
            $view = SmartyTool::getInstance('front');

            $langData = $view->getTemplateVars('current_lang') ?: $view->getTemplateVars('lang') ?: ['id_lang' => 1];
            $idLang = (int)($langData['id_lang'] ?? 1);

            $itemId = (int)($params[$idKey] ?? 0);
            if ($itemId === 0) {
                return '';
            }

            $db = new BunnyStreamFrontDb();
            $config = $db->getConfig();
            $libraryId = trim((string)($config['library_id_bs'] ?? ''));

            if ($libraryId === '') {
                return '';
            }

            $videos = $db->getVideosByVisibility($itemType, $itemId, $visibility);
            if (empty($videos)) {
                return '';
            }

            $tokenKey = trim((string)($config['token_key_bs'] ?? ''));
            $tokenTtl = max(60, (int)($config['token_ttl_bs'] ?? 7200));

            foreach ($videos as &$video) {
                $video['embed_url'] = self::buildEmbedUrl(
                    $libraryId,
                    (string)$video['video_guid_bs'],
                    $tokenKey,
                    $tokenTtl
                );
            }
            unset($video);

            $template = ROOT_DIR . 'plugins' . DS . 'MagixBunnyStream' . DS . 'views' . DS . 'front' . DS . 'widget.tpl';
            if (!file_exists($template)) {
                return '';
            }

            $view->assign('bs_widget_data', [
                'module'     => $itemType,
                'visibility' => $visibility,
                'items'      => $videos
            ]);

            // Si les URL sont signées avec expiration, on évite le cache HTML Smarty pour ne jamais servir un token expiré
            if ($tokenKey !== '') {
                $previousCaching = $view->caching;
                $view->setCaching(0);
                try {
                    return $view->fetch($template);
                } finally {
                    $view->setCaching($previousCaching);
                }
            }

            $cacheId = 'bunnystream_' . $visibility . '_' . $itemType . '_' . $itemId . '_' . $idLang;
            return $view->fetch($template, $cacheId);
        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function buildEmbedUrl(string $libraryId, string $videoGuid, string $tokenKey, int $ttl): string
    {
        $baseUrl = self::EMBED_BASE . rawurlencode($libraryId) . '/' . rawurlencode($videoGuid);

        if ($tokenKey === '') {
            return $baseUrl;
        }

        $expires = time() + $ttl;
        $token = hash('sha256', $tokenKey . $videoGuid . $expires);

        return $baseUrl . '?token=' . $token . '&expires=' . $expires;
    }
}

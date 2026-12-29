<?php

declare(strict_types=1);

namespace Plugins\MagixBunnyStream\src;

/*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 */

use App\Backend\Controller\BaseController;
use Plugins\MagixBunnyStream\db\BunnyStreamDb;
use Magepattern\Component\HTTP\Request;
use Magepattern\Component\Tool\SmartyTool;
use Magepattern\Component\Tool\FormTool;
use App\Component\Cache\CacheManager;
use App\Component\File\VideoUploadTool;

class BackendController extends BaseController
{
    public function run(): void
    {
        SmartyTool::addTemplateDir('bunnystream', ROOT_DIR . 'plugins' . DS . 'MagixBunnyStream' . DS . 'views' . DS . 'admin');

        $action = $_GET['action'] ?? 'index';

        if ($action === 'saveConfig' && Request::isMethod('POST')) {
            $this->processSaveConfig();
            return;
        }

        if ($action === 'testConfig' && Request::isMethod('POST')) {
            $this->processTestConfig();
            return;
        }

        if (method_exists($this, $action)) {
            $this->$action();
        } else {
            $this->index();
        }
    }

    private function index(): void
    {
        $db = new BunnyStreamDb();
        $config = $db->getConfig();

        $this->view->assign([
            'bs_config' => $config,
            'hashtoken' => $this->session->getToken()
        ]);

        $this->view->display('index.tpl');
    }

    private function processSaveConfig(): void
    {
        if (ob_get_length()) ob_clean();

        $token = $_POST['hashtoken'] ?? '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $ttl = max(60, (int)($_POST['token_ttl_bs'] ?? 7200));

        $data = [
            'library_id_bs'   => trim((string)($_POST['library_id_bs'] ?? '')),
            'apikey_bs'       => trim((string)($_POST['apikey_bs'] ?? '')),
            'cdn_hostname_bs' => trim((string)($_POST['cdn_hostname_bs'] ?? '')),
            'token_key_bs'    => trim((string)($_POST['token_key_bs'] ?? '')),
            'token_ttl_bs'    => $ttl
        ];

        $db = new BunnyStreamDb();
        if ($db->saveConfig($data)) {
            CacheManager::clearFrontend('magixbunnystream');
            $this->jsonResponse(true, 'Configuration Bunny Stream enregistrée avec succès.', ['type' => 'update']);
        }

        $this->jsonResponse(false, 'Erreur lors de la sauvegarde de la configuration.');
    }

    private function processTestConfig(): void
    {
        if (ob_get_length()) ob_clean();

        $token = $_POST['hashtoken'] ?? '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $postedConfig = [
            'library_id_bs'   => trim((string)($_POST['library_id_bs'] ?? '')),
            'apikey_bs'       => trim((string)($_POST['apikey_bs'] ?? '')),
            'cdn_hostname_bs' => trim((string)($_POST['cdn_hostname_bs'] ?? '')),
            'token_key_bs'    => trim((string)($_POST['token_key_bs'] ?? '')),
            'token_ttl_bs'    => max(60, (int)($_POST['token_ttl_bs'] ?? 7200))
        ];

        $usePosted = ($postedConfig['library_id_bs'] !== '' && $postedConfig['apikey_bs'] !== '');

        try {
            $client = $this->createClient($usePosted ? $postedConfig : null);
            $result = $client->testConnection();
            $total = (int)($result['totalItems'] ?? 0);

            $tokenStatus = !empty($postedConfig['token_key_bs'])
                ? 'Signature SHA-256 active.'
                : 'Aucune clé de signature (embeds non signés).';

            if (ob_get_length()) ob_clean();
            $this->jsonResponse(
                true,
                "Connexion Bunny Stream réussie ! Bibliothèque valide ({$total} vidéo(s) hébergée(s)). {$tokenStatus}"
            );
        } catch (\Throwable $e) {
            if (ob_get_length()) ob_clean();
            $this->jsonResponse(false, 'Échec du test API : ' . $e->getMessage());
        }
    }

    private function createClient(?array $customConfig = null): BunnyStreamClient
    {
        if ($customConfig !== null) {
            $cfg = $customConfig;
        } else {
            $db = new BunnyStreamDb();
            $cfg = $db->getConfig();
        }

        if (!$cfg || empty($cfg['library_id_bs']) || empty($cfg['apikey_bs'])) {
            throw new \RuntimeException('Configuration Bunny Stream incomplète (Library ID ou API Key manquant).');
        }

        return new BunnyStreamClient(
            (string)$cfg['library_id_bs'],
            (string)$cfg['apikey_bs'],
            (string)($cfg['cdn_hostname_bs'] ?? ''),
            (string)($cfg['token_key_bs'] ?? ''),
            (int)($cfg['token_ttl_bs'] ?? 7200)
        );
    }

    // ==========================================
    // MÉTHODES DU WIDGET (AJAX)
    // ==========================================

    public function loadList(): void
    {
        if (ob_get_length()) ob_clean();

        $itemType = $_GET['module'] ?? '';
        $itemId = (int)($_GET['id_module'] ?? 0);

        if (empty($itemType) || $itemId === 0) {
            echo '<div class="alert alert-warning">Paramètres manquants.</div>';
            return;
        }

        $db = new BunnyStreamDb();
        $videos = $db->fetchVideosByItem($itemType, $itemId);

        try {
            $client = $this->createClient();
            $hasStatusUpdate = false;

            foreach ($videos as &$video) {
                $guid = (string)($video['video_guid_bs'] ?? '');
                $currentStatus = (int)($video['status_bs'] ?? 0);

                // Interroge Bunny uniquement tant que la vidéo n'est pas finalisée (4 = Prête, 5/6 = Erreur)
                if ($guid !== '' && in_array($currentStatus, [0, 1, 2, 3], true)) {
                    try {
                        $details = $client->getVideo($guid);
                        $apiStatus = (int)($details['status'] ?? $currentStatus);
                        $encodeProgress = (int)($details['encodeProgress'] ?? 0);
                        $thumbFile = !empty($details['thumbnailFileName']) ? (string)$details['thumbnailFileName'] : 'thumbnail.jpg';

                        // Normalise à 4 dès que l'encodage est terminé (statut 4 ou statut 3 à 100%)
                        $normalizedStatus = ($apiStatus === 4 || ($apiStatus === 3 && $encodeProgress >= 100))
                            ? 4
                            : $apiStatus;

                        $newThumbUrl = $client->buildThumbnailUrl($guid, $thumbFile);

                        if ($normalizedStatus !== $currentStatus || $newThumbUrl !== $video['thumbnail_url_bs']) {
                            $db->updateVideoMeta((int)$video['id_bs_item'], [
                                'status_bs'        => $normalizedStatus,
                                'thumbnail_url_bs' => $newThumbUrl
                            ]);
                            $video['status_bs'] = $normalizedStatus;
                            $video['thumbnail_url_bs'] = $newThumbUrl;
                            $hasStatusUpdate = true;
                        }
                    } catch (\Throwable $syncErr) {
                        // On conserve l'état en BDD si l'appel unitaire échoue
                    }
                }

                $video['embed_url'] = $guid !== '' ? $client->buildEmbedUrl($guid) : '';
                if (empty($video['thumbnail_url_bs']) && $guid !== '') {
                    $video['thumbnail_url_bs'] = $client->buildThumbnailUrl($guid);
                }
            }
            unset($video);

            if ($hasStatusUpdate) {
                CacheManager::clearFrontend('magixbunnystream');
            }
        } catch (\Throwable $e) {
            foreach ($videos as &$video) {
                $video['embed_url'] = '';
            }
            unset($video);
        }

        $this->view->assign([
            'videos'    => $videos,
            'item_type' => $itemType,
            'item_id'   => $itemId,
            'hashtoken' => $this->session->getToken()
        ]);

        $this->view->display('ajax/manager.tpl');
    }


    public function upload(): void
    {
        if (ob_get_length()) ob_clean();

        $token = Request::isPost('hashtoken') ? $_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $itemType    = FormTool::simpleClean($_POST['module_bs'] ?? '');
        $itemId      = (int)($_POST['id_module'] ?? 0);
        $visibility  = FormTool::simpleClean($_POST['video_visibility'] ?? 'private');
        $customTitle = FormTool::simpleClean($_POST['video_title'] ?? '');

        if (!in_array($visibility, ['public', 'private', 'draft'], true)) {
            $visibility = 'private';
        }

        if (empty($itemType) || $itemId === 0) {
            $this->jsonResponse(false, 'Les références du module sont obligatoires.');
        }

        $uploadTool = new VideoUploadTool();
        $uploadResult = $uploadTool->singleVideoUpload('upload', ['video', $itemType, (string)$itemId]);

        if (!$uploadResult['status']) {
            $this->jsonResponse(false, $uploadResult['msg']);
        }

        $finalTitle = !empty($customTitle) ? $customTitle : pathinfo($_FILES['file']['name'], PATHINFO_FILENAME);
        if (empty($customTitle)) {
            $finalTitle = ucwords(str_replace(['_', '-'], ' ', $finalTitle));
        }

        $createdGuid = null;

        try {
            $client = $this->createClient();

            // 1. Création de la fiche vidéo sur Bunny Stream
            $created = $client->createVideo($finalTitle);
            $createdGuid = (string)$created['guid'];

            // 2. Transfert binaire en streaming disque vers Bunny Stream
            $client->uploadVideoFile($createdGuid, $uploadResult['full_path']);

            // 3. Nettoyage immédiat du fichier local temporaire
            $uploadTool->removeLocalVideo($uploadResult['full_path']);

            // 4. Enregistrement en BDD
            $db = new BunnyStreamDb();
            $db->insertVideo([
                'item_type'        => $itemType,
                'item_id'          => $itemId,
                'name_bs'          => $finalTitle,
                'video_guid_bs'    => $createdGuid,
                'visibility_bs'    => $visibility,
                'thumbnail_url_bs' => $client->buildThumbnailUrl($createdGuid),
                'status_bs'        => 1
            ]);

            CacheManager::clearFrontend('magixbunnystream');

            if (ob_get_length()) ob_clean();
            $this->jsonResponse(true, 'Vidéo transférée sur Bunny Stream avec succès.');
        } catch (\Throwable $e) {
            $uploadTool->removeLocalVideo($uploadResult['full_path']);

            // Nettoyage du GUID orphelin si la création avait réussi mais pas l'upload binaire
            if ($createdGuid !== null) {
                try {
                    $this->createClient()->deleteVideo($createdGuid);
                } catch (\Throwable $cleanupErr) {
                }
            }

            if (ob_get_length()) ob_clean();
            $this->jsonResponse(false, 'Erreur Bunny Stream : ' . $e->getMessage());
        }
    }

    public function syncVideos(): void
    {
        if (ob_get_length()) ob_clean();

        $token = Request::isPost('hashtoken') ? $_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $itemType = FormTool::simpleClean($_POST['module_bs'] ?? '');
        $itemId   = (int)($_POST['id_module'] ?? 0);

        if (empty($itemType) || $itemId === 0) {
            $this->jsonResponse(false, 'Les références du module sont obligatoires.');
        }

        $db = new BunnyStreamDb();
        $videos = $db->fetchVideosByItem($itemType, $itemId);

        if (empty($videos)) {
            $this->jsonResponse(false, 'Aucune vidéo à synchroniser.');
        }

        try {
            $client = $this->createClient();
            $updated = 0;
            $encoding = 0;
            $failed = 0;
            $debugDetails = [];

            foreach ($videos as $video) {
                if (empty($video['video_guid_bs'])) {
                    continue;
                }

                $details = $client->getVideo((string)$video['video_guid_bs']);
                $status = (int)($details['status'] ?? 0);
                $progress = (int)($details['encodeProgress'] ?? 0);
                $normalizedStatus = ($status === 4 || ($status === 3 && $progress >= 100)) ? 4 : $status;
                $thumbFile = !empty($details['thumbnailFileName']) ? (string)$details['thumbnailFileName'] : 'thumbnail.jpg';

                if (in_array($status, [5, 6], true)) {
                    $failed++;
                } elseif ($status < 4) {
                    $encoding++;
                }

                $db->updateVideoMeta((int)$video['id_bs_item'], [
                    'status_bs' => $normalizedStatus,
                    'thumbnail_url_bs' => $client->buildThumbnailUrl((string)$video['video_guid_bs'], $thumbFile)
                ]);

                $debugDetails[] = "statut {$status} ({$progress}%)";
                $updated++;
            }

            CacheManager::clearFrontend('magixbunnystream');

            $msg = "{$updated} vidéo(s) synchronisée(s) [" . implode(', ', $debugDetails) . "].";
            if ($failed > 0) {
                $msg .= " {$failed} en erreur côté Bunny Stream.";
            } elseif ($encoding > 0) {
                $msg .= " {$encoding} encore en cours d'encodage.";
            }

            if (ob_get_length()) ob_clean();
            $this->jsonResponse(true, $msg);

        } catch (\Throwable $e) {
            if (ob_get_length()) ob_clean();
            $this->jsonResponse(false, 'Erreur de synchronisation : ' . $e->getMessage());
        }
    }

    public function delete(): void
    {
        if (ob_get_length()) ob_clean();

        $token = Request::isPost('hashtoken') ? $_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $idVideo = (int)($_POST['id_bs_item'] ?? 0);

        if ($idVideo > 0) {
            $db = new BunnyStreamDb();
            $video = $db->getVideoById($idVideo);

            if ($video && !empty($video['video_guid_bs'])) {
                try {
                    $this->createClient()->deleteVideo((string)$video['video_guid_bs']);
                } catch (\Throwable $e) {
                    // On poursuit la suppression en BDD même si la vidéo n'existe plus côté Bunny
                }
            }

            if ($db->deleteVideo($idVideo)) {
                CacheManager::clearFrontend('magixbunnystream');
                if (ob_get_length()) ob_clean();
                $this->jsonResponse(true, 'Vidéo supprimée avec succès.');
            }
        }

        $this->jsonResponse(false, 'Impossible de supprimer cette vidéo.');
    }

    public function reorder(): void
    {
        if (ob_get_length()) ob_clean();

        $token = Request::isPost('hashtoken') ? $_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $orderedIds = $_POST['ids'] ?? [];

        if (!empty($orderedIds) && is_array($orderedIds)) {
            $db = new BunnyStreamDb();
            if ($db->reorderVideo($orderedIds)) {
                CacheManager::clearFrontend('magixbunnystream');
                $this->jsonResponse(true, 'Ordre mis à jour.');
            }
        }

        $this->jsonResponse(false, 'Erreur lors du tri.');
    }
    /**
     * Met à jour le titre et la visibilité (public / private / draft) d'une vidéo existante.
     */
    public function update(): void
    {
        if (ob_get_length()) ob_clean();

        if (!Request::isMethod('POST')) {
            $this->jsonResponse(false, 'Méthode non autorisée.');
        }

        $token = Request::isPost('hashtoken') ? $_POST['hashtoken'] : '';
        if (!$this->session->validateToken($token)) {
            $this->jsonResponse(false, 'Session expirée.');
        }

        $idVideo     = (int)($_POST['id_bs_item'] ?? 0);
        $visibility  = FormTool::simpleClean($_POST['video_visibility'] ?? '');
        $customTitle = FormTool::simpleClean($_POST['video_title'] ?? '');

        if ($idVideo <= 0) {
            $this->jsonResponse(false, 'Identifiant de vidéo invalide.');
        }

        if (!in_array($visibility, ['public', 'private', 'draft'], true)) {
            $this->jsonResponse(false, 'Niveau de visibilité invalide.');
        }

        $db = new BunnyStreamDb();
        $video = $db->getVideoById($idVideo);

        if (!$video) {
            $this->jsonResponse(false, 'Vidéo introuvable.');
        }

        $finalTitle = ($customTitle !== '') ? $customTitle : (string)$video['name_bs'];

        // Synchronise le nouveau titre côté Bunny Stream s'il a changé
        if ($finalTitle !== (string)$video['name_bs'] && !empty($video['video_guid_bs'])) {
            try {
                $this->createClient()->updateVideo((string)$video['video_guid_bs'], $finalTitle);
            } catch (\Throwable $e) {
                // On conserve la mise à jour locale même si le renommage distant échoue
            }
        }

        $updated = $db->updateVideoMeta($idVideo, [
            'name_bs'       => $finalTitle,
            'visibility_bs' => $visibility
        ]);

        if ($updated) {
            CacheManager::clearFrontend('magixbunnystream');
            if (ob_get_length()) ob_clean();
            $this->jsonResponse(true, 'Vidéo mise à jour avec succès.');
        }

        $this->jsonResponse(false, 'Erreur lors de la mise à jour de la vidéo.');
    }

}
?>
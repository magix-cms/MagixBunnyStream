<?php

declare(strict_types=1);

namespace Plugins\MagixBunnyStream\src;

/*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 */

class BunnyStreamClient
{
    private const API_BASE = 'https://video.bunnycdn.com/library/';
    private const EMBED_BASE = 'https://player.mediadelivery.net/embed/';

    private string $libraryId;
    private string $apiKey;
    private string $cdnHostname;
    private string $tokenSecurityKey;
    private int $tokenTtl;

    public function __construct(
        string $libraryId,
        string $apiKey,
        string $cdnHostname = '',
        string $tokenSecurityKey = '',
        int $tokenTtl = 7200
    ) {
        $this->libraryId = trim($libraryId);
        $this->apiKey = trim($apiKey);
        $this->cdnHostname = trim($cdnHostname);
        $this->tokenSecurityKey = trim($tokenSecurityKey);
        $this->tokenTtl = max(60, $tokenTtl);

        if ($this->libraryId === '' || $this->apiKey === '') {
            throw new \RuntimeException('Library ID et Stream API Key Bunny Stream obligatoires.');
        }
    }

    /**
     * Teste les identifiants en listant 1 vidéo de la bibliothèque.
     */
    public function testConnection(): array
    {
        return $this->requestJson('GET', $this->libraryId . '/videos?page=1&itemsPerPage=1');
    }

    /**
     * Étape 1 de l'upload : crée l'objet vidéo sur Bunny Stream et retourne son GUID.
     */
    public function createVideo(string $title): array
    {
        $response = $this->requestJson('POST', $this->libraryId . '/videos', [
            'title' => $title
        ]);

        if (empty($response['guid'])) {
            throw new \RuntimeException('Bunny Stream n\'a pas retourné de GUID vidéo.');
        }

        return $response;
    }

    /**
     * Étape 2 de l'upload : transfère le fichier binaire en streaming disque (faible RAM).
     */
    public function uploadVideoFile(string $videoGuid, string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException('Fichier vidéo local introuvable ou illisible.');
        }

        $fileSize = filesize($filePath);
        if ($fileSize === false || $fileSize === 0) {
            throw new \RuntimeException('Le fichier vidéo local est vide.');
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Impossible d\'ouvrir le fichier vidéo pour le transfert.');
        }

        $url = self::API_BASE . rawurlencode($this->libraryId) . '/videos/' . rawurlencode($videoGuid);
        $ch = curl_init($url);

        try {
            curl_setopt_array($ch, [
                CURLOPT_UPLOAD         => true,
                CURLOPT_INFILE         => $handle,
                CURLOPT_INFILESIZE     => $fileSize,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 30,
                CURLOPT_TIMEOUT        => 3600,
                CURLOPT_HTTPHEADER     => [
                    'AccessKey: ' . $this->apiKey,
                    'Content-Type: application/octet-stream',
                    'Accept: application/json'
                ]
            ]);

            $rawBody = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);

            if ($rawBody === false) {
                throw new \RuntimeException('Erreur réseau cURL : ' . $curlErr);
            }

            $decoded = json_decode($rawBody, true) ?: [];

            if ($httpCode < 200 || $httpCode >= 300 || (isset($decoded['success']) && $decoded['success'] === false)) {
                $msg = $decoded['message'] ?? $decoded['Message'] ?? ('HTTP ' . $httpCode);
                throw new \RuntimeException('Échec upload binaire Bunny Stream : ' . $msg);
            }

            return $decoded;
        } finally {
            curl_close($ch);
            fclose($handle);
        }
    }

    /**
     * Récupère les métadonnées et l'état d'encodage d'une vidéo.
     * Statuts Bunny : 0=créée, 1=uploadée, 2=traitement, 3=transcodage, 4=prête, 5=erreur.
     */
    public function getVideo(string $videoGuid): array
    {
        return $this->requestJson('GET', $this->libraryId . '/videos/' . rawurlencode($videoGuid));
    }

    /**
     * Supprime définitivement une vidéo sur Bunny Stream.
     */
    public function deleteVideo(string $videoGuid): array
    {
        return $this->requestJson('DELETE', $this->libraryId . '/videos/' . rawurlencode($videoGuid));
    }

    /**
     * Génère l'URL d'embed (signée en SHA-256 si token_key_bs est configuré).
     */
    public function buildEmbedUrl(string $videoGuid, ?int $ttlSeconds = null): string
    {
        $baseUrl = self::EMBED_BASE . rawurlencode($this->libraryId) . '/' . rawurlencode($videoGuid);

        if ($this->tokenSecurityKey === '') {
            return $baseUrl;
        }

        $expires = time() + ($ttlSeconds ?? $this->tokenTtl);
        $token = hash('sha256', $this->tokenSecurityKey . $videoGuid . $expires);

        return $baseUrl . '?token=' . $token . '&expires=' . $expires;
    }

    /**
     * Construit l'URL de miniature via le Pull Zone Hostname Bunny (ex: vz-xxxx.b-cdn.net).
     */
    public function buildThumbnailUrl(string $videoGuid, string $thumbnailFile = 'thumbnail.jpg'): ?string
    {
        if ($this->cdnHostname === '') {
            return null;
        }

        $host = preg_replace('#^https?://#i', '', rtrim($this->cdnHostname, '/'));
        return 'https://' . $host . '/' . rawurlencode($videoGuid) . '/' . rawurlencode($thumbnailFile);
    }

    private function requestJson(string $method, string $endpoint, ?array $payload = null): array
    {
        $url = self::API_BASE . ltrim($endpoint, '/');
        $ch = curl_init($url);

        $headers = [
            'AccessKey: ' . $this->apiKey,
            'Accept: application/json'
        ];

        $options = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 60,
        ];

        if ($payload !== null) {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
        }

        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);

        $rawBody = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($rawBody === false) {
            throw new \RuntimeException('Erreur réseau cURL : ' . $curlErr);
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = $decoded['Message'] ?? $decoded['message'] ?? ('HTTP ' . $httpCode);
            throw new \RuntimeException('Erreur API Bunny Stream : ' . $msg);
        }

        return $decoded;
    }
    /**
     * Met à jour le titre d'une vidéo existante sur Bunny Stream.
     */
    public function updateVideo(string $videoGuid, string $title): array
    {
        return $this->requestJson('POST', $this->libraryId . '/videos/' . rawurlencode($videoGuid), [
            'title' => $title
        ]);
    }

}
?>
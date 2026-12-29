{*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 *}
{extends file="layout.tpl"}

{block name='head:title'}Configuration Bunny Stream{/block}

{block name='article'}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="bi bi-camera-reels me-2 text-warning"></i> Plugin Bunny Stream
        </h1>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="m-0 fw-bold text-primary">Paramètres de la bibliothèque Bunny Stream</h6>
        </div>

        <div class="card-body p-4">
            <form id="bs_config_form" action="index.php?controller=MagixBunnyStream&action=saveConfig" method="post" class="validate_form">
                <input type="hidden" name="hashtoken" value="{$hashtoken|default:''}">

                <div class="alert alert-info mb-4">
                    <i class="bi bi-info-circle me-2"></i>
                    Récupérez ces identifiants dans votre tableau de bord <strong>Bunny.net &gt; Stream &gt; Votre Library &gt; API</strong> et <strong>Security</strong>.
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label for="library_id_bs" class="form-label fw-medium">Video Library ID <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="library_id_bs" name="library_id_bs" value="{$bs_config.library_id_bs|default:''|escape:'html'}" placeholder="Ex: 245891" required>
                    </div>
                    <div class="col-md-6 mt-3 mt-md-0">
                        <label for="apikey_bs" class="form-label fw-medium">Stream API Key <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="apikey_bs" name="apikey_bs" value="{$bs_config.apikey_bs|default:''|escape:'html'}" required>
                        <div class="form-text text-muted">Clé spécifique à la bibliothèque (onglet API de la Library).</div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label for="cdn_hostname_bs" class="form-label fw-medium">CDN Hostname (Pull Zone)</label>
                        <input type="text" class="form-control" id="cdn_hostname_bs" name="cdn_hostname_bs" value="{$bs_config.cdn_hostname_bs|default:''|escape:'html'}" placeholder="Ex: vz-a1b2c3d4-e5f.b-cdn.net">
                        <div class="form-text text-muted">Utilisé pour afficher les miniatures des vidéos dans l'administration.</div>
                    </div>
                    <div class="col-md-6 mt-3 mt-md-0">
                        <label for="token_ttl_bs" class="form-label fw-medium">Durée de validité du jeton (secondes)</label>
                        <input type="number" class="form-control" id="token_ttl_bs" name="token_ttl_bs" min="60" max="86400" value="{$bs_config.token_ttl_bs|default:7200}">
                        <div class="form-text text-muted">Par défaut : 7200 secondes (2 heures) avant expiration du lien signé.</div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <label for="token_key_bs" class="form-label fw-medium">Token Authentication Key (Embed View Token)</label>
                        <input type="password" class="form-control" id="token_key_bs" name="token_key_bs" value="{$bs_config.token_key_bs|default:''|escape:'html'}" placeholder="Laissez vide si Embed View Token Authentication est désactivé">
                        <div class="form-text text-muted">
                            Recommandé pour les vidéos privées (Magixcartpay) : activez <em>Embed View Token Authentication</em> dans Bunny Stream &gt; Security et collez la clé ici.
                        </div>
                    </div>
                </div>

                <div id="bs_test_result" class="alert d-none mb-4" role="alert"></div>

                <hr class="my-4">
                <div class="d-flex justify-content-end gap-2">
                    <button class="btn btn-outline-primary px-4" type="button" id="bs_btn_test">
                        <i class="bi bi-plug me-1"></i> Tester la connexion
                    </button>
                    <button class="btn btn-danger px-4" type="submit">
                        <i class="bi bi-save me-1"></i> Sauvegarder la configuration
                    </button>
                </div>
            </form>
        </div>
    </div>
{/block}

{block name="javascripts" append}
    <script>
        {literal}
        document.addEventListener('DOMContentLoaded', function() {
            const btnTest = document.getElementById('bs_btn_test');
            const form = document.getElementById('bs_config_form');
            const resultBox = document.getElementById('bs_test_result');

            if (!btnTest || !form) return;

            btnTest.addEventListener('click', async function() {
                const originalHtml = btnTest.innerHTML;
                btnTest.disabled = true;
                btnTest.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Test en cours...';

                if (resultBox) {
                    resultBox.className = 'alert d-none mb-4';
                    resultBox.textContent = '';
                }

                const formData = new FormData(form);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta && csrfMeta.getAttribute('content')) {
                    formData.set('hashtoken', csrfMeta.getAttribute('content'));
                }

                try {
                    const response = await fetch('index.php?controller=MagixBunnyStream&action=testConfig', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });

                    const data = await response.json();
                    const isSuccess = Boolean(data.status || data.success);
                    const message = data.message || (isSuccess ? 'Connexion API validée.' : 'Erreur lors du test.');

                    if (resultBox) {
                        resultBox.className = `alert ${isSuccess ? 'alert-success' : 'alert-danger'} mb-4`;
                        resultBox.innerHTML = `<i class="bi ${isSuccess ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-2"></i>${message}`;
                    }

                    if (typeof MagixToast !== 'undefined') {
                        isSuccess ? MagixToast.success(message) : MagixToast.error(message);
                    }
                } catch (error) {
                    if (resultBox) {
                        resultBox.className = 'alert alert-danger mb-4';
                        resultBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-2"></i>Erreur réseau ou réponse serveur invalide.';
                    }
                    if (typeof MagixToast !== 'undefined') {
                        MagixToast.error('Erreur réseau lors du test de connexion.');
                    }
                } finally {
                    btnTest.disabled = false;
                    btnTest.innerHTML = originalHtml;
                }
            });
        });
        {/literal}
    </script>
{/block}

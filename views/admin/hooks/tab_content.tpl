<div class="tab-pane fade" id="magix-bunnystream-pane" role="tabpanel" aria-labelledby="magix-bunnystream-tab" tabindex="0">
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-body">

            {* VUE 1 : LA ZONE AJAX (Liste) *}
            <div id="magix-bunnystream-app" data-module="{$bs_module}" data-id="{$bs_id_module}">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-warning mb-3" role="status"></div>
                    <p>Chargement des vidéos...</p>
                </div>
            </div>

            {* VUE 2 : LE FORMULAIRE D'UPLOAD / ÉDITION (piloté par MagixForms.initUploadForms) *}
            <div id="bs_view_form" style="display: none;">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <h5 class="mb-0 text-dark" id="bs_form_title">
                        <i class="bi bi-cloud-arrow-up me-2 text-warning"></i>Uploader une vidéo sur Bunny Stream
                    </h5>
                    <div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="bsApp.showList()">
                            <i class="bi bi-arrow-left"></i> Retour à la liste
                        </button>
                    </div>
                </div>

                <form id="bs_form_element"
                      class="upload_form"
                      action="index.php?controller=MagixBunnyStream&action=upload"
                      method="post"
                      enctype="multipart/form-data"
                      data-max-size="800"
                      data-upload-label="Envoi vers le serveur en cours..."
                      data-processing-label="Transfert binaire vers Bunny Stream en cours (veuillez patienter)...">

                    <input type="hidden" id="bs_id_bs_item" name="id_bs_item" value="0">
                    <input type="hidden" name="module_bs" value="{$bs_module}">
                    <input type="hidden" name="id_module" value="{$bs_id_module}">

                    {* Titre Optionnel *}
                    <div class="mb-4">
                        <label for="bs_video_title" class="form-label fw-bold">
                            <i class="bi bi-type-h1 me-2"></i>Titre de la vidéo
                        </label>
                        <input type="text" class="form-control" name="video_title" id="bs_video_title" placeholder="Ex: Module 1 - Introduction">
                        <div class="form-text text-muted">
                            Laissez vide pour utiliser automatiquement le nom du fichier envoyé.
                        </div>
                    </div>

                    {* Info vidéo courante (affiché uniquement en mode édition) *}
                    <div id="bs_current_video_info" class="alert alert-light border d-none mb-4">
                        <i class="bi bi-camera-reels text-warning me-2"></i>
                        <strong>GUID Bunny Stream :</strong> <span id="bs_current_video_guid" class="font-monospace"></span>
                    </div>

                    {* Fichier Vidéo (affiché uniquement en mode ajout) *}
                    <div id="bs_file_upload_block" class="bg-light p-4 rounded border mb-4">
                        <label class="form-label fw-bold"><i class="bi bi-file-earmark-play me-2"></i>Fichier source</label>
                        <input class="form-control form-control-lg" type="file" name="file" id="bs_file_input" accept="video/mp4,video/x-m4v,video/avi,video/quicktime,video/mpeg">
                        <div class="form-text text-muted mt-2">
                            Formats : MP4, AVI, MOV, MPEG (max. 800 Mo). Le fichier temporaire est supprimé du serveur dès le transfert terminé.
                        </div>
                    </div>

                    {* Visibilité *}
                    <div class="mb-4">
                        <label class="form-label fw-bold"><i class="bi bi-shield-lock me-2"></i>Niveau de visibilité</label>
                        <div class="d-flex gap-4 mt-2 p-3 border rounded bg-white">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="video_visibility" id="bs_vis_private" value="private" checked>
                                <label class="form-check-label fw-medium text-success" for="bs_vis_private">Privée (Tunnel de vente)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="video_visibility" id="bs_vis_public" value="public">
                                <label class="form-check-label text-dark" for="bs_vis_public">Publique</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="video_visibility" id="bs_vis_draft" value="draft">
                                <label class="form-check-label text-muted" for="bs_vis_draft">Brouillon</label>
                            </div>
                        </div>
                    </div>

                    {* Barre de progression gérée par MagixForms *}
                    <div class="progress-container d-none mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1 small fw-bold">
                            <span class="progress-status text-primary"></span>
                            <span class="progress-percentage">0%</span>
                        </div>
                        <div class="progress" style="height: 12px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%;"></div>
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="d-flex justify-content-end align-items-center">
                        <button type="button" class="btn btn-secondary me-2 px-4" id="bs_btn_cancel" onclick="bsApp.showList()">Annuler</button>
                        <button type="submit" class="btn btn-danger px-5" id="bs_btn_save">
                            <i class="bi bi-cloud-upload me-2"></i> Transférer
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

{* MODALE D'APERÇU / TEST DE LECTURE VIDÉO *}
<div class="modal fade" id="bs_preview_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="bs_preview_title">Aperçu vidéo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-0 bg-dark">
                <div class="ratio ratio-16x9">
                    <iframe id="bs_preview_iframe"
                            src=""
                            loading="lazy"
                            allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin"
                            class="border-0"></iframe>
                </div>
            </div>
            <div class="modal-footer bg-light justify-content-between small">
                <span class="text-muted text-truncate" id="bs_preview_url"></span>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

{block name="javascripts" append}
    <script>
        {literal}
        document.addEventListener('DOMContentLoaded', function() {
            const bsForm = document.getElementById('bs_form_element');
            const fileInput = document.getElementById('bs_file_input');
            const btnSave = document.getElementById('bs_btn_save');

            if (typeof MagixAjaxManager !== 'undefined') {
                window.bsApp = new MagixAjaxManager(
                    'magix-bunnystream-app',
                    'magix-bunnystream-tab',
                    'MagixBunnyStream',
                    'bs',
                    'bs_item'
                );

                // 1. Mode Ajout (upload avec barre de progression)
                const originalAddItem = window.bsApp.addItem.bind(window.bsApp);
                window.bsApp.addItem = function() {
                    originalAddItem();

                    if (bsForm) {
                        bsForm.setAttribute('action', 'index.php?controller=MagixBunnyStream&action=upload');
                        const progressContainer = bsForm.querySelector('.progress-container');
                        if (progressContainer) progressContainer.classList.add('d-none');
                    }

                    document.getElementById('bs_id_bs_item').value = '0';
                    document.getElementById('bs_video_title').value = '';
                    document.getElementById('bs_vis_private').checked = true;

                    if (fileInput) {
                        fileInput.disabled = false;
                        fileInput.value = '';
                    }
                    if (btnSave) {
                        btnSave.disabled = true;
                        btnSave.classList.add('disabled');
                        btnSave.innerHTML = '<i class="bi bi-cloud-upload me-2"></i> Transférer';
                    }

                    document.getElementById('bs_file_upload_block').classList.remove('d-none');
                    document.getElementById('bs_current_video_info').classList.add('d-none');
                    document.getElementById('bs_form_title').innerHTML = '<i class="bi bi-cloud-arrow-up me-2 text-warning"></i>Uploader une vidéo sur Bunny Stream';
                };

                // 2. Mode Édition (titre + visibilité sans ré-uploader la vidéo)
                window.bsApp.editItem = function(btn) {
                    if (!btn || !btn.dataset.id) {
                        MagixToast.error("Impossible de récupérer les données de la vidéo.");
                        return;
                    }

                    originalAddItem();

                    if (bsForm) {
                        bsForm.setAttribute('action', 'index.php?controller=MagixBunnyStream&action=update');
                        const progressContainer = bsForm.querySelector('.progress-container');
                        if (progressContainer) progressContainer.classList.add('d-none');
                    }

                    document.getElementById('bs_id_bs_item').value = btn.dataset.id;
                    document.getElementById('bs_video_title').value = btn.dataset.title || '';

                    const visRadio = document.getElementById('bs_vis_' + (btn.dataset.visibility || 'private'));
                    if (visRadio) visRadio.checked = true;

                    if (fileInput) {
                        fileInput.value = '';
                        fileInput.disabled = true;
                    }
                    if (btnSave) {
                        btnSave.disabled = false;
                        btnSave.classList.remove('disabled');
                        btnSave.innerHTML = '<i class="bi bi-save me-2"></i> Enregistrer';
                    }

                    document.getElementById('bs_file_upload_block').classList.add('d-none');
                    document.getElementById('bs_current_video_guid').textContent = btn.dataset.guid || '';
                    document.getElementById('bs_current_video_info').classList.remove('d-none');
                    document.getElementById('bs_form_title').innerHTML = '<i class="bi bi-pencil-square me-2 text-warning"></i>Modifier la vidéo';
                };

                // 3. Aperçu vidéo dans la modale
                window.bsApp.previewVideo = function(embedUrl, title, visibility) {
                    const modalEl = document.getElementById('bs_preview_modal');
                    const iframe = document.getElementById('bs_preview_iframe');
                    const titleEl = document.getElementById('bs_preview_title');
                    const urlEl = document.getElementById('bs_preview_url');

                    if (!modalEl || !iframe || !embedUrl) {
                        MagixToast.error("URL d'aperçu indisponible. Vérifiez la configuration Bunny Stream.");
                        return;
                    }

                    if (modalEl.parentNode !== document.body) {
                        document.body.appendChild(modalEl);
                    }

                    titleEl.textContent = `${title} (${visibility})`;
                    urlEl.textContent = embedUrl;
                    iframe.src = embedUrl;

                    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();
                };

                // 4. Synchronisation des statuts d'encodage et miniatures
                window.bsApp.syncVideos = function() {
                    const btn = document.getElementById('bs_btn_sync');
                    const originalHtml = btn ? btn.innerHTML : '';
                    if (btn) {
                        btn.disabled = true;
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Synchronisation...';
                    }

                    const appEl = document.getElementById('magix-bunnystream-app');
                    const moduleInput = document.getElementById('bs_module');
                    const idModuleInput = document.getElementById('bs_id_module');
                    const tokenInput = document.getElementById('bs_hashtoken');
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

                    const token = (csrfMeta && csrfMeta.getAttribute('content')) || (tokenInput ? tokenInput.value : '');
                    const moduleName = (moduleInput && moduleInput.value) || (appEl ? appEl.dataset.module : '');
                    const idModule = (idModuleInput && idModuleInput.value) || (appEl ? appEl.dataset.id : '');

                    const formData = new FormData();
                    formData.append('hashtoken', token);
                    formData.append('module_bs', moduleName);
                    formData.append('id_module', idModule);

                    fetch('index.php?controller=MagixBunnyStream&action=syncVideos', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status || data.success) {
                                MagixToast.success(data.message || 'Statuts synchronisés.');
                                this.loadList();
                            } else {
                                MagixToast.error(data.message || 'Erreur de synchronisation.');
                            }
                        })
                        .catch(() => {
                            MagixToast.error('Erreur réseau lors de la synchronisation.');
                        })
                        .finally(() => {
                            if (btn) {
                                btn.disabled = false;
                                btn.innerHTML = originalHtml;
                            }
                        });
                };
            }

            if (bsForm) {
                bsForm.addEventListener('magix:uploadSuccess', function() {
                    if (window.bsApp) {
                        const isEdit = fileInput && fileInput.disabled;
                        setTimeout(() => {
                            window.bsApp.showList();
                            window.bsApp.loadList();
                        }, isEdit ? 250 : 800);
                    }
                });
            }

            const previewModalEl = document.getElementById('bs_preview_modal');
            if (previewModalEl) {
                previewModalEl.addEventListener('hidden.bs.modal', function() {
                    const iframe = document.getElementById('bs_preview_iframe');
                    if (iframe) iframe.src = '';
                });
            }
        });
        {/literal}
    </script>
{/block}

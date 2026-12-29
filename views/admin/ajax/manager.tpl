<input type="hidden" id="bs_hashtoken" value="{$hashtoken}">
<input type="hidden" id="bs_module" value="{$item_type}">
<input type="hidden" id="bs_id_module" value="{$item_id}">

<div id="bs_view_list">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="mb-0 text-gray-800">
            <i class="bi bi-camera-reels me-2 text-warning"></i>Vidéos Bunny Stream
        </h5>
        <div class="d-flex gap-2">
            {if !empty($videos)}
                <button type="button" class="btn btn-outline-secondary btn-sm" id="bs_btn_sync" onclick="bsApp.syncVideos()">
                    <i class="bi bi-arrow-repeat me-1"></i> Rafraîchir les statuts
                </button>
            {/if}
            <button type="button" class="btn btn-primary btn-sm" onclick="bsApp.addItem()">
                <i class="bi bi-upload me-1"></i> Ajouter une vidéo
            </button>
        </div>
    </div>

    {if !empty($videos)}
        <div class="table-responsive bg-white rounded border">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th style="width: 40px;"></th>
                    <th style="width: 140px;">Aperçu</th>
                    <th>Vidéo &amp; GUID</th>
                    <th class="text-center" style="width: 130px;">Encodage</th>
                    <th class="text-center" style="width: 120px;">Visibilité</th>
                    <th class="text-end" style="width: 165px;">Actions</th>
                </tr>
                </thead>
                <tbody class="ajax-sortable-list">
                {foreach $videos as $video}
                    <tr data-id="{$video.id_bs_item}">
                        <td class="text-center text-muted cursor-move" title="Glisser pour réorganiser">
                            <i class="bi bi-grip-vertical fs-5"></i>
                        </td>
                        <td>
                            {if !empty($video.thumbnail_url_bs)}
                                <button type="button"
                                        class="btn p-0 border-0 position-relative d-block"
                                        onclick="bsApp.previewVideo('{$video.embed_url|escape:'javascript'}', '{$video.name_bs|escape:'javascript'}', '{$video.visibility_bs|escape:'javascript'}')"
                                        title="Tester la lecture">
                                    <img src="{$video.thumbnail_url_bs|escape:'html'}?v={$video.status_bs}"
                                         alt="{$video.name_bs|escape:'html'}"
                                         referrerpolicy="strict-origin-when-cross-origin"
                                         class="img-thumbnail"
                                         style="width: 120px; height: 68px; object-fit: cover;"
                                         onerror="this.classList.add('d-none');this.nextElementSibling.classList.remove('d-none');this.nextElementSibling.classList.add('d-flex');">
                                    <div class="bg-light border rounded d-none align-items-center justify-content-center text-muted"
                                         style="width: 120px; height: 68px;"
                                         title="Vignette indisponible (403/404)">
                                        <i class="bi bi-image-alt fs-4"></i>
                                    </div>
                                </button>
                            {else}
                                <div class="bg-light border rounded d-flex align-items-center justify-content-center text-muted" style="width: 120px; height: 68px;">
                                    <i class="bi bi-film fs-4"></i>
                                </div>
                            {/if}
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{$video.name_bs|escape:'html'}</div>
                            <div class="small text-muted mt-1">
                                <code>{$video.video_guid_bs|escape:'html'}</code>
                            </div>
                        </td>
                        <td class="text-center">
                            {if $video.status_bs == 4}
                                <span class="badge bg-success-subtle text-success border border-success">Prête</span>
                            {elseif $video.status_bs == 5}
                                <span class="badge bg-danger" title="Erreur d'encodage Bunny (code 5)">Erreur encodage</span>
                            {elseif $video.status_bs == 6}
                                <span class="badge bg-danger" title="Échec de l'upload binaire (code 6)">Échec upload</span>
                            {elseif $video.status_bs == 0}
                                <span class="badge bg-secondary" title="Vidéo créée sans fichier (code 0)">En attente</span>
                            {else}
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning" title="Statut Bunny : {$video.status_bs}">Encodage...</span>
                            {/if}
                        </td>
                        <td class="text-center">
                            {if $video.visibility_bs == 'private'}
                                <span class="badge bg-success"><i class="bi bi-lock-fill me-1"></i>Privée</span>
                            {elseif $video.visibility_bs == 'public'}
                                <span class="badge bg-primary"><i class="bi bi-globe me-1"></i>Publique</span>
                            {else}
                                <span class="badge bg-secondary"><i class="bi bi-file-earmark me-1"></i>Brouillon</span>
                            {/if}
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary me-1"
                                    onclick="bsApp.previewVideo('{$video.embed_url|escape:'javascript'}', '{$video.name_bs|escape:'javascript'}', '{$video.visibility_bs|escape:'javascript'}')"
                                    title="Tester la vidéo">
                                <i class="bi bi-play-fill"></i>
                            </button>
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary me-1"
                                    data-id="{$video.id_bs_item}"
                                    data-title="{$video.name_bs|escape:'html'}"
                                    data-visibility="{$video.visibility_bs|escape:'html'}"
                                    data-guid="{$video.video_guid_bs|escape:'html'}"
                                    onclick="bsApp.editItem(this)"
                                    title="Modifier le titre ou la visibilité">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="bsApp.deleteItem({$video.id_bs_item})"
                                    title="Supprimer">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
    {else}
        <div class="alert alert-light border text-center text-muted py-4 mb-0">
            Aucune vidéo Bunny Stream n'a été liée à cet élément.
        </div>
    {/if}
</div>

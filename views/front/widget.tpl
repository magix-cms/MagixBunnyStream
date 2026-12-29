{*
 * This file is part of MAGIX CMS.
 * Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS).
 * License: GPLv3
 *}

{if !empty($bs_widget_data.items)}
    <div class="magix-bunnystream-widget {if $bs_widget_data.visibility == 'private'}my-4{else}my-5{/if}" style="clear: both;">
        <div class="d-flex align-items-center mb-4">
            {if $bs_widget_data.visibility == 'private'}
                <i class="bi bi-play-btn-fill fs-3 text-success me-2"></i>
                <h4 class="h5 mb-0 fw-bold">{#private_videos_title#|default:'Vos vidéos de formation'}</h4>
            {else}
                <i class="bi bi-play-circle fs-2 text-danger me-3"></i>
                <h3 class="h4 mb-0 fw-bold">{#videos_title#|default:'Nos Vidéos'}</h3>
            {/if}
        </div>

        {assign var="videoCount" value=$bs_widget_data.items|count}
        <div class="row {if $videoCount > 1}row-cols-1 row-cols-md-2 row-cols-lg-3{/if} g-4">
            {foreach $bs_widget_data.items as $video}
                <div class="{if $videoCount == 1}col-12 col-md-8 col-lg-6{else}col{/if}">
                    <div class="card shadow-sm h-100 border-0 bg-body-tertiary">
                        <div class="ratio ratio-16x9 rounded-top overflow-hidden">
                            <iframe
                                    src="{$video.embed_url|escape:'html'}"
                                    loading="lazy"
                                    allow="accelerometer; gyroscope; encrypted-media; picture-in-picture; fullscreen"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    title="{$video.name_bs|escape:'html'}"
                                    class="border-0 w-100 h-100">
                            </iframe>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title h6 fw-medium text-truncate mb-0" title="{$video.name_bs|escape:'html'}">
                                {$video.name_bs|escape:'html'}
                            </h5>
                        </div>
                    </div>
                </div>
            {/foreach}
        </div>
    </div>
{/if}

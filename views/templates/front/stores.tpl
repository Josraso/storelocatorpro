{**
 * Store Locator Pro - Frontend Template
 * Enhanced with filters, geolocation, and pagination
 *}

<div class="store-locator-wrap">
    
    {* Search Section *}
    <section class="search-section">
        <form id="storeSearchForm" method="get" action="{$link->getModuleLink('storelocatorpro', 'stores')}">
            <div class="search-box">
                <i class="material-icons search-icon">search</i>
                <input 
                    type="text" 
                    id="storeSearchInput"
                    name="search" 
                    value="{$search|escape:'html':'UTF-8'}"
                    placeholder="{l s='Search by city, postal code or name...' mod='storelocatorpro'}"
                    autocomplete="off"
                >
                <button type="submit">
                    {l s='Search' mod='storelocatorpro'}
                </button>
            </div>
        </form>

        {if $enable_geolocation}
        <div class="text-center mt-20">
            <button type="button" id="geolocateBtn" class="geo-btn">
                <i class="material-icons">my_location</i>
                {l s='Find stores near me' mod='storelocatorpro'}
            </button>
        </div>
        {/if}

        {if $search}
        <div class="search-info">
            <span>{l s='Results for:' mod='storelocatorpro'} <strong>"{$search|escape:'html':'UTF-8'}"</strong></span>
            <a href="{$link->getModuleLink('storelocatorpro', 'stores')}" id="clearSearch" class="clear-btn">
                {l s='Clear' mod='storelocatorpro'}
            </a>
        </div>
        {/if}
    </section>

    {* Filters Section *}
    {if $available_features}
    <section class="filters-section">
        {foreach $available_features as $code => $feature}
        <label class="filter-item">
            <input type="checkbox" class="filter-checkbox" name="features[]" value="{$code}">
            <span>{$feature|escape:'html':'UTF-8'}</span>
        </label>
        {/foreach}
    </section>
    {/if}

    {* Loader *}
    <div id="storeLoader" class="loader hidden">
        <div class="spinner"></div>
        <p>{l s='Loading stores...' mod='storelocatorpro'}</p>
    </div>

    {* Map Section *}
    <section class="map-section">
        <div class="map-header">
            <h2 class="section-title">
                {l s='Store Map' mod='storelocatorpro'}
            </h2>
            <button type="button" id="mapToggleBtn" class="map-toggle-btn">
                <i class="material-icons">map</i>
                <span>{l s='Toggle Map' mod='storelocatorpro'}</span>
                <i class="material-icons arrow">keyboard_arrow_down</i>
            </button>
        </div>
        <div id="mapWrap" class="map-wrap">
            <div id="storeMap"></div>
        </div>
    </section>

    {* Stores Section *}
    <section class="stores-section">
        <div class="stores-header">
            <h2 class="section-title">
                {l s='Our Stores' mod='storelocatorpro'}
                {if $total_stores}
                <span class="store-count">({$total_stores})</span>
                {/if}
            </h2>
            {if $total_stores > 0}
            <span class="stores-count">
                {l s='Showing' mod='storelocatorpro'} {$stores|count} {l s='of' mod='storelocatorpro'} {$total_stores} {l s='stores' mod='storelocatorpro'}
            </span>
            {/if}
        </div>

        <div id="storesGrid" class="stores-grid">
            {if $stores && count($stores) > 0}
                {foreach $stores as $store}
                <div class="store-card" 
                     data-id="{$store.id_store}"
                     data-lat="{$store.latitude}" 
                     data-lng="{$store.longitude}"
                     data-name="{$store.name|escape:'html':'UTF-8'}"
                     data-address="{$store.address|escape:'html':'UTF-8'}">
                    
                    {* Store Image *}
                    <div class="store-img">
                        {assign var="image_path" value="{$module_dir}views/img/stores/{$store.id_store}.jpg"}
                        <img 
                            src="{$image_path}" 
                            alt="{$store.name|escape:'html':'UTF-8'}"
                            onerror="this.src='{$module_dir}views/img/default-store.jpg'"
                            loading="lazy"
                        >
                        {if isset($store.distance)}
                        <span class="distance-badge">{$store.distance|round:1} km</span>
                        {/if}
                    </div>

                    {* Store Body *}
                    <div class="store-body">
                        
                        {* Store Header *}
                        <div class="store-header">
                            <h3>{$store.name|escape:'html':'UTF-8'}</h3>
                            <a href="https://maps.google.com/?q={$store.latitude},{$store.longitude}" 
                               target="_blank" 
                               class="gmaps-link"
                               title="{l s='View on Google Maps' mod='storelocatorpro'}">
                                <i class="material-icons">place</i>
                            </a>
                        </div>

                        {* Store Info *}
                        <div class="store-info">
                            
                            {* Address *}
                            <div class="info-item">
                                <i class="material-icons">location_on</i>
                                <div>
                                    <strong>{$store.address|escape:'html':'UTF-8'}</strong>
                                    {$store.city|escape:'html':'UTF-8'}, {$store.postcode|escape:'html':'UTF-8'}
                                    {if $store.state}, {$store.state|escape:'html':'UTF-8'}{/if}
                                </div>
                            </div>

                            {* Phone *}
                            {if $store.phone}
                            <div class="info-item">
                                <i class="material-icons">phone</i>
                                <a href="tel:{$store.phone|escape:'html':'UTF-8'}">
                                    {$store.phone|escape:'html':'UTF-8'}
                                </a>
                            </div>
                            {/if}

                            {* Email *}
                            {if $store.email}
                            <div class="info-item">
                                <i class="material-icons">email</i>
                                <a href="mailto:{$store.email|escape:'html':'UTF-8'}">
                                    {$store.email|escape:'html':'UTF-8'}
                                </a>
                            </div>
                            {/if}

                            {* Hours *}
                            {if $store.hours}
                            <div class="info-item">
                                <i class="material-icons">schedule</i>
                                <div>
                                    <button type="button" class="hours-btn" data-target="hours-{$store.id_store}">
                                        {l s='Opening hours' mod='storelocatorpro'}
                                        <i class="material-icons arrow-hours">keyboard_arrow_down</i>
                                    </button>
                                    <div id="hours-{$store.id_store}" class="hours-content">
                                        {$store.hours nofilter}
                                    </div>
                                </div>
                            </div>
                            {/if}

                        </div>

                        {* Features *}
                        {if $store.features}
                        <div class="store-features">
                            {foreach json_decode($store.features, true) as $feature}
                            <span class="feature-badge">
                                <i class="material-icons">{$available_features[$feature]|default:'check'}</i>
                                {$feature|escape:'html':'UTF-8'}
                            </span>
                            {/foreach}
                        </div>
                        {/if}

                        {* Description *}
                        {if $store.description}
                        <div class="store-desc">
                            {$store.description nofilter}
                        </div>
                        {/if}

                        {* Actions *}
                        <div class="store-actions">
                            <button type="button" class="btn-map" onclick="StoreLocatorPro.focusMapMarker({$store.id_store})">
                                <i class="material-icons">map</i>
                                {l s='View on map' mod='storelocatorpro'}
                            </button>
                            <a href="https://www.google.com/maps/dir/?api=1&destination={$store.latitude},{$store.longitude}" 
                               target="_blank" 
                               class="btn-directions">
                                <i class="material-icons">directions</i>
                                {l s='Get directions' mod='storelocatorpro'}
                            </a>
                        </div>

                    </div>
                </div>
                {/foreach}
            {else}
                {* No Results *}
                <div class="no-stores">
                    <i class="material-icons">store</i>
                    <h3>{l s='No stores found' mod='storelocatorpro'}</h3>
                    <p>{l s='Try a different search or clear filters' mod='storelocatorpro'}</p>
                    <a href="{$link->getModuleLink('storelocatorpro', 'stores')}" class="btn-primary">
                        {l s='View all stores' mod='storelocatorpro'}
                    </a>
                </div>
            {/if}
        </div>

        {* Pagination *}
        {if $total_pages > 1}
        <div id="pagination">
            <div class="pagination-wrap">
                {for $i=1 to $total_pages}
                <a href="{$link->getModuleLink('storelocatorpro', 'stores', ['page' => $i, 'search' => $search])}" 
                   class="page-link {if $i == $current_page}active{/if}" 
                   data-page="{$i}">
                    {$i}
                </a>
                {/for}
            </div>
        </div>
        {/if}

    </section>

</div>

{* Initialize hours toggle *}
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.hours-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const content = document.getElementById(targetId);
            
            if (content) {
                content.classList.toggle('show');
                this.classList.toggle('active');
            }
        });
    });
});
</script>
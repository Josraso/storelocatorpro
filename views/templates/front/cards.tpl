{**
 * Store Locator Pro: resultados (también los devuelve el AJAX)
 *}
{if $slp_stores}
  <p class="slp-count">
    {if $slp_nearest}
      {l s='There are no stores within that distance. These are the closest ones:' mod='storelocatorpro'}
    {else}
      {l s='Stores found:' mod='storelocatorpro'} <strong>{$slp_total|intval}</strong>
    {/if}
  </p>
  <ul class="slp-grid">
    {foreach from=$slp_stores item=store}
      <li class="slp-card" id="slp-store-{$store.id|intval}">
        {if $store.image}
          <a href="{$store.url|escape:'html':'UTF-8'}" class="slp-image" tabindex="-1" aria-hidden="true"><img src="{$store.image|escape:'html':'UTF-8'}" alt="" loading="lazy"></a>
        {/if}
        <div class="slp-body">
          <h2 class="slp-name"><a href="{$store.url|escape:'html':'UTF-8'}">{$store.name|escape:'html':'UTF-8'}</a></h2>
          {if $store.status || $store.distance}
            <p class="slp-status">
              {if $store.status}<span class="{if $store.open}slp-open{else}slp-closed{/if}">{$store.status|escape:'html':'UTF-8'}</span>{/if}
              {if $store.distance}<span class="slp-distance">{$store.distance|escape:'html':'UTF-8'}</span>{/if}
            </p>
          {/if}
          <p class="slp-address">{$store.address|escape:'html':'UTF-8'}</p>
          {if $store.phone}<p><a href="tel:{$store.phone_link|escape:'html':'UTF-8'}">{$store.phone|escape:'html':'UTF-8'}</a></p>{/if}
          {if $store.email}<p><a href="mailto:{$store.email|escape:'html':'UTF-8'}">{$store.email|escape:'html':'UTF-8'}</a></p>{/if}
          {if $store.hours || $store.notes}
            <details class="slp-hours">
              <summary>{l s='Opening hours' mod='storelocatorpro'}</summary>
              {if $store.hours}
                <table>
                  {foreach from=$store.hours item=slp_day}
                    <tr{if $slp_day.today} class="slp-today"{/if}><th scope="row">{$slp_day.day|escape:'html':'UTF-8'}</th><td>{$slp_day.text|escape:'html':'UTF-8'}</td></tr>
                  {/foreach}
                </table>
              {/if}
              {if $store.notes}<div class="slp-text">{$store.notes nofilter}</div>{/if}
            </details>
          {/if}
          {if $store.features}
            <ul class="slp-tags">{foreach from=$store.features item=slp_tag}<li>{$slp_tag|escape:'html':'UTF-8'}</li>{/foreach}</ul>
          {/if}
          <div class="slp-actions">
            {if $store.located}<button type="button" class="slp-btn slp-btn-alt" data-slp-show="{$store.id|intval}">{l s='View on map' mod='storelocatorpro'}</button>{/if}
            <a class="slp-btn" href="{$store.directions|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Get directions' mod='storelocatorpro'}</a>
          </div>
        </div>
      </li>
    {/foreach}
  </ul>
  {if $slp_pages}
    <nav class="slp-pages" aria-label="{l s='Pages' mod='storelocatorpro'}">
      {foreach from=$slp_pages key=slp_number item=slp_link}
        <a href="{$slp_link|escape:'html':'UTF-8'}" data-slp-page="{$slp_number|intval}"{if $slp_number == $slp_page} aria-current="page"{/if}>{$slp_number|intval}</a>
      {/foreach}
    </nav>
  {/if}
{else}
  <div class="slp-empty">
    <p><strong>{l s='No stores found' mod='storelocatorpro'}</strong></p>
    <p>{l s='Try another search or remove some filters.' mod='storelocatorpro'}</p>
    <a class="slp-btn" href="{$slp_all_url|escape:'html':'UTF-8'}">{l s='View all stores' mod='storelocatorpro'}</a>
  </div>
{/if}

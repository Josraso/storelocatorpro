{**
 * Store Locator Pro: ficha de una tienda
 *}
{extends file='page.tpl'}

{block name='page_title'}{$slp_store.name|escape:'html':'UTF-8'}{/block}

{block name='page_content'}
<div id="slp" class="slp slp-detail" style="--slp-color: {$slp_color|escape:'html':'UTF-8'}">
  <script type="application/ld+json">{$slp_schema nofilter}</script>
  <div class="slp-columns">
    <div>
      {if $slp_store.image}<img class="slp-photo" src="{$slp_store.image|escape:'html':'UTF-8'}" alt="{$slp_store.name|escape:'html':'UTF-8'}">{/if}
      {if $slp_store.status}<p class="slp-status"><span class="{if $slp_store.open}slp-open{else}slp-closed{/if}">{$slp_store.status|escape:'html':'UTF-8'}</span></p>{/if}
      <p class="slp-address">{$slp_store.address|escape:'html':'UTF-8'}{if $slp_store.country}<br>{$slp_store.country|escape:'html':'UTF-8'}{/if}</p>
      {if $slp_store.phone}<p><a href="tel:{$slp_store.phone_link|escape:'html':'UTF-8'}">{$slp_store.phone|escape:'html':'UTF-8'}</a></p>{/if}
      {if $slp_store.email}<p><a href="mailto:{$slp_store.email|escape:'html':'UTF-8'}">{$slp_store.email|escape:'html':'UTF-8'}</a></p>{/if}
      {if $slp_store.features}
        <ul class="slp-tags">{foreach from=$slp_store.features item=slp_tag}<li>{$slp_tag|escape:'html':'UTF-8'}</li>{/foreach}</ul>
      {/if}
      <div class="slp-actions">
        <a class="slp-btn" href="{$slp_store.directions|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Get directions' mod='storelocatorpro'}</a>
        <a class="slp-btn slp-btn-alt" href="{$slp_all_url|escape:'html':'UTF-8'}">{l s='View all stores' mod='storelocatorpro'}</a>
      </div>
    </div>
    <div>
      {if $slp_store.located}
        <div id="slp-map" class="slp-map" role="region" aria-label="{l s='Store map' mod='storelocatorpro'}"></div>
        <script type="application/json" id="slp-markers">{$slp_markers nofilter}</script>
      {/if}
      {if $slp_store.hours || $slp_store.notes}
        <h2 class="slp-name">{l s='Opening hours' mod='storelocatorpro'}</h2>
        <div class="slp-hours">
          {if $slp_store.hours}
            <table>
              {foreach from=$slp_store.hours item=slp_day}
                <tr{if $slp_day.today} class="slp-today"{/if}><th scope="row">{$slp_day.day|escape:'html':'UTF-8'}</th><td>{$slp_day.text|escape:'html':'UTF-8'}</td></tr>
              {/foreach}
            </table>
          {/if}
          {if $slp_store.notes}<div class="slp-text">{$slp_store.notes nofilter}</div>{/if}
        </div>
      {/if}
    </div>
  </div>
  {if $slp_store.description}<div class="slp-text">{$slp_store.description nofilter}</div>{/if}
</div>
{/block}

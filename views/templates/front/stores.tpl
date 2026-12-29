{**
 * Store Locator Pro: página del localizador
 *}
{extends file='page.tpl'}

{block name='page_title'}{l s='Our stores' mod='storelocatorpro'}{/block}

{block name='page_content'}
<div id="slp" class="slp" style="--slp-color: {$slp_color|escape:'html':'UTF-8'}">
  <form id="slp-form" class="slp-form" method="get" action="{$slp_all_url|escape:'html':'UTF-8'}">
    {foreach from=$slp_hidden key=slp_key item=slp_value}
      <input type="hidden" name="{$slp_key|escape:'html':'UTF-8'}" value="{$slp_value|escape:'html':'UTF-8'}">
    {/foreach}
    <div class="slp-search">
      <label for="slp-search" class="slp-sr">{l s='Search by city, postcode or name' mod='storelocatorpro'}</label>
      <input type="search" id="slp-search" name="search" value="{$slp_search|escape:'html':'UTF-8'}" maxlength="100"
        placeholder="{l s='Search by city, postcode or name' mod='storelocatorpro'}" autocomplete="off">
      <button type="submit" class="slp-btn">{l s='Search' mod='storelocatorpro'}</button>
    </div>

    {if $slp_geolocation}
      <div class="slp-near" id="slp-near" hidden>
        <button type="button" id="slp-geo" class="slp-btn slp-btn-alt" aria-pressed="false">{l s='Stores near me' mod='storelocatorpro'}</button>
        <label for="slp-radius">{l s='Within' mod='storelocatorpro'}</label>
        <select id="slp-radius">
          {foreach from=$slp_radiuses item=slp_km}
            <option value="{$slp_km|intval}"{if $slp_km == $slp_radius} selected{/if}>{$slp_km|intval} km</option>
          {/foreach}
        </select>
      </div>
    {/if}

    {if $slp_features || $slp_has_schedules}
      <fieldset class="slp-filters">
        <legend class="slp-sr">{l s='Filters' mod='storelocatorpro'}</legend>
        {if $slp_has_schedules}
          <label class="slp-chip"><input type="checkbox" name="open_now" value="1"{if $slp_open_now} checked{/if}> {l s='Open now' mod='storelocatorpro'}</label>
        {/if}
        {foreach from=$slp_features key=slp_code item=slp_name}
          <label class="slp-chip"><input type="checkbox" name="features[]" value="{$slp_code|escape:'html':'UTF-8'}"{if in_array($slp_code, $slp_selected)} checked{/if}> {$slp_name|escape:'html':'UTF-8'}</label>
        {/foreach}
      </fieldset>
    {/if}
  </form>

  <p id="slp-message" class="slp-message" role="alert" hidden></p>
  <div id="slp-map" class="slp-map" role="region" aria-label="{l s='Store map' mod='storelocatorpro'}"></div>
  <script type="application/json" id="slp-markers">{$slp_markers nofilter}</script>

  <div id="slp-results" aria-live="polite">
    {include file='module:storelocatorpro/views/templates/front/cards.tpl'}
  </div>
</div>
{/block}

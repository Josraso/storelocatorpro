{foreach from=$slp_services key=code item=name}
  <div class="checkbox">
    <label><input type="checkbox" name="slp_features[]" value="{$code|escape:'html':'UTF-8'}"{if in_array($code, $slp_checked)} checked="checked"{/if}> {$name|escape:'html':'UTF-8'}</label>
  </div>
{/foreach}
<p class="help-block">En la web solo salen como filtro los servicios que tenga alguna tienda.</p>

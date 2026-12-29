<div id="slp-admin-map-box" data-url="{$slp_geocode_url|escape:'html':'UTF-8'}" data-lat="{$slp_center.lat|escape:'html':'UTF-8'}" data-lng="{$slp_center.lng|escape:'html':'UTF-8'}" data-zoom="{$slp_center.zoom|intval}">
  <button type="button" class="btn btn-default" id="slp-locate"><i class="icon-search"></i> Buscar con la dirección de arriba</button>
  <span id="slp-locate-status" role="status"></span>
  <div id="slp-admin-map"></div>
  <p class="help-block">Haz clic en el mapa o arrastra la marca para ajustar el punto exacto.</p>
</div>

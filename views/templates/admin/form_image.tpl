{if $slp_image}
  <p><img src="{$slp_image|escape:'html':'UTF-8'}" alt="" class="img-thumbnail" style="max-width:240px"></p>
  <div class="checkbox"><label><input type="checkbox" name="slp_image_delete" value="1"> Quitar la imagen</label></div>
{/if}
<input type="file" name="slp_image" accept="image/*">
<p class="help-block">JPG, PNG o GIF de hasta 8 MB. Se reduce sola si es muy grande.</p>

{if $height && $width && $height>0 && $width>0}
{assign var = "aspect_ratio" value = $width / $height}
{else}
{assign var="aspect_ratio" value=1.3333}
{/if}
<div class="card-img-top image-placeholder" style="aspect-ratio: {$aspect_ratio};">
  {!"camera"|icon}
</div>
Image placeholders / dummy images
===================

## Image placeholder

This is default image with camera icon, intended to replace missing image on live site. It is responsive and it is basically simple <code>div</code> with <code>aspect-ratio</code> property set as inline style.

Smarty code in templates:  
<code>{render partial="shared/image_placeholder" width=400 height=300}</code>

[example]
<div class="card-img-top image-placeholder" style="aspect-ratio: 1.3333333333333;">
  <span class="fas fa-camera" aria-hidden="true"></span>
</div>
[/example]

## Dummy image for development purposes

Utility for generating image placeholders or dummy images. This feature is intended for design and development purpposes and should be not used in production.

### Usage
Simply write <code>img</code> tag with <code>src</code> attribute in following format:

<code>SVGPlaceholder/width/height/backgroundColor</code>

This fake URL will be replaced with SVG image in Data URI format.

Parameters are optional. If width and/or height are not set they would be taken from image`s <code>width</code> and <code>height</code> attributes. If image has <code>width</code> and/or <code>height</code> attributes these will be used as  <code>width</code> and/or <code>height</code> attributes of resulting SVG, otherwise SVG would have only <code>viewBox</code> attribute specified.

If background color is not set randomly generated light, low-saturated color will be used.

### Usage examples

#### Image with size specified in src attribute only

[example]
<img src="SVGPlaceholder/1200/200/" alt="" class="img-fluid">
[/example]

#### Image with size specified both in src attribute and width and height attributes

[example]
<img src="SVGPlaceholder/1200/200/" alt="" class="img-fluid" width="300" height="50">
[/example]

#### Image with size specified in width and height attributes only

[example]
<img src="SVGPlaceholder" alt="" class="img-fluid" width="300" height="50">
[/example]

#### Image with custom background color
[example]
<img src="SVGPlaceholder/800/150/#000" alt="" class="img-fluid mb-2">
<img src="SVGPlaceholder/800/150/deeppink" alt="" class="img-fluid">
[/example]
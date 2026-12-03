import Alpine from 'alpinejs';
import { shrinkImage, shrinkInto } from './image-shrink';

window.Alpine = Alpine;
window.shrinkImage = shrinkImage;

// $shrinkInto(inputElement, options) — see resources/js/image-shrink.js
Alpine.magic('shrinkInto', () => shrinkInto);

Alpine.start();

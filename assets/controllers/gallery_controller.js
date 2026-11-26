import {Controller} from '@hotwired/stimulus';
import lightGallery from 'lightgallery';
// Plugins
import lgThumbnail from 'lightgallery/plugins/thumbnail'
import lgZoom from 'lightgallery/plugins/zoom'

/*
 * Gallery controller!
 * https://github.com/sachinchoolur/lightGallery
 *
 * Any element with a data-controller="hello" attribute will cause
 * this controller to be executed. The name "hello" comes from the filename:
 * hello_controller.js -> "hello"
 *
 * Delete this file or adapt it for your use!
 */
export default class extends Controller {
    connect() {
        // Slides are the elements carrying data-src (images only), not the
        // direct children of the container, which is lightGallery's default.
        this.gallery = lightGallery(this.element, {
            selector: '.gallery-item',
            plugins: [lgZoom, lgThumbnail],
            speed: 500,
            licenseKey: '0000-0000-000-0000',
        });
    }

    disconnect() {
        // Turbo reconnects the controller on navigation; avoid stacking instances.
        this.gallery?.destroy();
        this.gallery = null;
    }
}

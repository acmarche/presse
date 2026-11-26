import {Controller} from '@hotwired/stimulus';
import Dropzone from "dropzone";

export default class extends Controller {
    connect() {
        // If you are using an older version than Dropzone 6.0.0,
        // then you need to disabled the autoDiscover behaviour here:
        //Dropzone.autoDiscover = false;

        let myDropzone = new Dropzone("#formdrop", {
            options: {
                dictDefaultMessage: "Drag your files here or click to upload"
            }
        });
        myDropzone.on("addedfile", file => {
            console.log(`File added: ${file.name}`);
        });
    }

}

import "./bootstrap";
import CryptoJS from "crypto-js";
window.CryptoJS = CryptoJS;
import "./validations";

// PDF.js — loaded from node_modules, worker URL resolved by Vite
import * as pdfjsLib from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;
window.pdfjsLib = pdfjsLib;
// import '../../vendor/masmerise/livewire-toaster/resources/js';
import toastr from "toastr";
import Sortable from 'sortablejs';
import "toastr/build/toastr.min.css";
import Highcharts from 'highcharts';
import '../../vendor/rappasoft/laravel-livewire-tables/resources/imports/laravel-livewire-tables-all.js';


window.Highcharts = Highcharts;


// Optional default settings
toastr.options = {
    positionClass: "toast-top-right",
    closeButton: true,
    progressBar: true,
};
window.Sortable = Sortable;
window.addEventListener('toastr', event => {
    console.log('Toastr Event Data:', event.detail); // Debug purpose

    const data = event.detail[0] || {}; // Livewire passes arguments in an array
    const type = data.type || 'info';
    const message = data.message || 'No message found';

    switch (type) {
        case 'success':
            toastr.success(message);
            break;
        case 'error':
            toastr.error(message);
            break;
        case 'info':
            toastr.info(message);
            break;
        case 'warning':
            toastr.warning(message);
            break;
    }
});
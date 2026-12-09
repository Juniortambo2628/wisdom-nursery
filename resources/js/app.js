import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { initReveal } from './reveal';
import { initAjaxForms } from './ajax-forms';
import locationPicker from './location-picker';

Alpine.plugin(collapse);
Alpine.data('locationPicker', locationPicker);
window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    initAjaxForms();
    if (document.documentElement.classList.contains('reveal-ready')) initReveal();
});

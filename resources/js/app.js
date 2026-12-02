import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { initReveal } from './reveal';
import { initAjaxForms } from './ajax-forms';

Alpine.plugin(collapse);
window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    Alpine.start();
    initAjaxForms();
    if (document.documentElement.classList.contains('reveal-ready')) initReveal();
});

import Alpine from 'alpinejs';
import './lightbox';

window.Alpine = Alpine;

Alpine.start();

/** Ocultar o mostrar el menú lateral de los paneles; se recuerda entre páginas. */
document.addEventListener('click', (event) => {
    const hide = event.target.closest('[data-sidebar-hide]');
    const show = event.target.closest('[data-sidebar-show]');
    if (!hide && !show) {
        return;
    }
    const hidden = Boolean(hide);
    try {
        localStorage.setItem('navegaya.sidebar.hidden', hidden ? '1' : '0');
    } catch (error) {
        // Sin almacenamiento local el cambio dura solo en esta página.
    }
    document.documentElement.classList.toggle('ny-sidebar-hidden', hidden);
    document.querySelector(hidden ? '[data-sidebar-show]' : '[data-sidebar-hide]')?.focus();
});

/** Ancho de la barra de desplazamiento, para que las cabeceras de borde a borde no generen scroll horizontal. */
const setScrollbarWidth = () => {
    document.documentElement.style.setProperty('--ny-scrollbar', `${window.innerWidth - document.documentElement.clientWidth}px`);
};
setScrollbarWidth();
window.addEventListener('resize', setScrollbarWidth);
document.addEventListener('DOMContentLoaded', setScrollbarWidth);

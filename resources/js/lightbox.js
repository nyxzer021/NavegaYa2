/**
 * Visor de fotos en grande para todo el sitio.
 *
 * Uso: agrega data-lightbox="grupo" a una <img> o a un <a href="imagen">.
 * Las fotos con el mismo grupo se recorren con las flechas. Si el archivo
 * no es una imagen (por ejemplo un PDF), se muestra dentro de un marco.
 * Opcional: data-lightbox-src (archivo grande) y data-lightbox-caption.
 */
const state = { items: [], index: 0, opener: null };
let overlay = null;

function sourceOf(element) {
    return element.dataset.lightboxSrc || (element.tagName === 'A' ? element.href : element.currentSrc || element.src);
}

function captionOf(element) {
    const image = element.tagName === 'IMG' ? element : element.querySelector('img');

    return element.dataset.lightboxCaption || image?.alt || element.getAttribute('title') || '';
}

function build() {
    overlay = document.createElement('div');
    overlay.className = 'ny-lightbox';
    overlay.hidden = true;
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Foto ampliada');
    overlay.innerHTML = `
        <div class="ny-lightbox-bar">
            <span data-lb-count></span>
            <div class="ny-lightbox-actions">
                <a data-lb-open target="_blank" rel="noopener">Abrir original</a>
                <button type="button" data-lb-close aria-label="Cerrar">&times;</button>
            </div>
        </div>
        <div class="ny-lightbox-stage" data-lb-stage></div>
        <p class="ny-lightbox-caption" data-lb-caption></p>
        <button type="button" class="ny-lightbox-prev" data-lb-prev aria-label="Foto anterior">&lsaquo;</button>
        <button type="button" class="ny-lightbox-next" data-lb-next aria-label="Foto siguiente">&rsaquo;</button>`;
    document.body.appendChild(overlay);

    overlay.querySelector('[data-lb-close]').addEventListener('click', close);
    overlay.querySelector('[data-lb-prev]').addEventListener('click', () => show(state.index - 1));
    overlay.querySelector('[data-lb-next]').addEventListener('click', () => show(state.index + 1));
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target.matches('[data-lb-stage]')) {
            close();
        }
    });
}

function show(index) {
    const total = state.items.length;
    state.index = (index + total) % total;
    const element = state.items[state.index];
    const source = sourceOf(element);
    const stage = overlay.querySelector('[data-lb-stage]');

    stage.replaceChildren();
    const image = new Image();
    image.alt = captionOf(element);
    image.src = source;
    image.addEventListener('error', () => {
        const frame = document.createElement('iframe');
        frame.src = source;
        frame.title = image.alt || 'Documento';
        stage.replaceChildren(frame);
    }, { once: true });
    stage.appendChild(image);

    overlay.querySelector('[data-lb-caption]').textContent = captionOf(element);
    overlay.querySelector('[data-lb-count]').textContent = total > 1 ? `${state.index + 1} de ${total}` : '';
    overlay.querySelector('[data-lb-open]').href = source;
    overlay.querySelector('[data-lb-prev]').hidden = total < 2;
    overlay.querySelector('[data-lb-next]').hidden = total < 2;
}

function open(element) {
    if (!overlay) {
        build();
    }
    const group = element.dataset.lightbox;
    state.items = group
        ? [...document.querySelectorAll('[data-lightbox]')].filter((item) => item.dataset.lightbox === group)
        : [element];
    state.opener = element;
    overlay.hidden = false;
    document.documentElement.style.overflow = 'hidden';
    show(Math.max(0, state.items.indexOf(element)));
    overlay.querySelector('[data-lb-close]').focus();
}

function close() {
    if (!overlay || overlay.hidden) {
        return;
    }
    overlay.hidden = true;
    overlay.querySelector('[data-lb-stage]').replaceChildren();
    document.documentElement.style.overflow = '';
    state.opener?.focus?.();
}

document.addEventListener('click', (event) => {
    const element = event.target.closest('[data-lightbox]');
    if (!element || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
        return;
    }
    event.preventDefault();
    open(element);
});

document.addEventListener('keydown', (event) => {
    if (!overlay || overlay.hidden) {
        const element = event.target.closest?.('img[data-lightbox]');
        if (element && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            open(element);
        }

        return;
    }
    if (event.key === 'Escape') {
        close();
    } else if (event.key === 'ArrowLeft' && state.items.length > 1) {
        show(state.index - 1);
    } else if (event.key === 'ArrowRight' && state.items.length > 1) {
        show(state.index + 1);
    } else if (event.key === 'Tab') {
        const focusable = [...overlay.querySelectorAll('a[href], button:not([hidden])')];
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
});

/** Las imágenes con visor se pueden abrir también con el teclado. */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('img[data-lightbox]:not([tabindex])').forEach((image) => {
        image.tabIndex = 0;
        image.setAttribute('role', 'button');
    });
});

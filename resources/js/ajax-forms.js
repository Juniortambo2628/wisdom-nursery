/**
 * Add to cart / quote without reloading the page.
 *
 * A form marked data-ajax is posted in the background. The server answers as usual
 * (redirect back to this page), and only the parts of the page marked data-swap with an
 * id are replaced from that answer: the cart and quote panel, the plant's buttons, the
 * header cart count and the status message. Scroll position and everything else stay.
 * If anything goes wrong, the form is sent the normal way, so nothing is ever lost.
 */
export function initAjaxForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form[data-ajax]') || event.defaultPrevented) return;
        event.preventDefault();

        const buttons = form.querySelectorAll('button');
        buttons.forEach((b) => { b.disabled = true; });
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                credentials: 'same-origin',
            });
            if (!response.ok || !response.redirected) throw new Error('unexpected answer');
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            document.querySelectorAll('[data-swap][id]').forEach((current) => {
                const fresh = next.getElementById(current.id);
                if (fresh) current.replaceWith(document.importNode(fresh, true));
            });
        } catch {
            form.removeAttribute('data-ajax');
            form.submit(); // fall back to a normal page load
        } finally {
            buttons.forEach((b) => { b.disabled = false; });
        }
    });
}

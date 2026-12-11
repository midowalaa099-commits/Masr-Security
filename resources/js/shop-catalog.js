export function shopCatalog() {
    let controller;
    let sequence = 0;
    let pendingUrl;
    let historyListener;
    let successfulUrl;
    let controlsMarkup;
    let resultsMarkup;
    const key = url => { const normalized = new URL(url, window.location.href); normalized.searchParams.sort(); return normalized.href; };
    return {
        loading: false, failed: false, filterOpen: false,
        init() {
            successfulUrl = key(window.location.href);
            controlsMarkup = this.$refs.controls.innerHTML;
            resultsMarkup = this.$refs.results.innerHTML;
            historyListener = () => this.load(window.location.href, false);
            window.addEventListener('popstate', historyListener);
        },
        destroy() { controller?.abort(); window.removeEventListener('popstate', historyListener); },
        navigate(event) {
            const link = event.target.closest('a[data-shop-link], [data-shop-pagination] a');
            if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault(); this.load(link.href);
        },
        submit(event) {
            if (!event.target.matches('[data-shop-form]')) return;
            event.preventDefault(); this.form(event.target);
        },
        change(event) { const form = event.target.closest('[data-shop-form]'); if (form) this.form(form); },
        form(form) { const url = new URL(form.action); url.search = new URLSearchParams(new FormData(form)).toString(); this.load(url.href); },
        retry() { if (pendingUrl) this.load(pendingUrl, true, true); },
        async load(url, push = true, force = false) {
            if (!force && !this.failed && ((this.loading && key(url) === key(pendingUrl)) || (!this.loading && key(url) === successfulUrl))) return;
            controller?.abort(); controller = new AbortController(); const current = ++sequence;
            pendingUrl = url; this.loading = true; this.failed = false;
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error('filter');
                const data = await response.json();
                if (current !== sequence) return;
                if (typeof data.controls !== 'string' || typeof data.results !== 'string') throw new Error('filter');
                const positions = Object.fromEntries([...this.$refs.controls.querySelectorAll('[data-chip-row]')].map(row => [row.dataset.chipRow, row.dataset.chipDirection === 'rtl' ? row.scrollWidth - row.clientWidth - row.scrollLeft : row.scrollLeft]));
                const active = document.activeElement;
                const focused = this.$refs.controls.contains(active) ? active.name : null;
                const editing = focused && active.tagName === 'INPUT' ? { value: active.value, start: active.selectionStart, end: active.selectionEnd } : null;
                if (data.controls !== controlsMarkup) {
                    this.$refs.controls.innerHTML = data.controls;
                    controlsMarkup = data.controls;
                    this.$refs.controls.querySelectorAll('[data-chip-row]').forEach(row => {
                        row.dataset.chipOffset = positions[row.dataset.chipRow] ?? 0;
                    });
                }
                if (data.results !== resultsMarkup) {
                    this.$refs.results.innerHTML = data.results;
                    resultsMarkup = data.results;
                }
                this.$nextTick(() => {
                    if (focused) {
                        const input = [...this.$refs.controls.querySelectorAll('[name]')].find(input => input.name === focused);
                        if (input && editing) {
                            input.value = editing.value;
                            if (editing.start !== null && input.setSelectionRange) input.setSelectionRange(editing.start, editing.end);
                        }
                        input?.focus({ preventScroll: true });
                    }
                });
                successfulUrl = key(url);
                if (push && url !== window.location.href) history.pushState({}, '', url);
            } catch (error) { if (error.name !== 'AbortError' && current === sequence) this.failed = true; }
            finally { if (current === sequence) this.loading = false; }
        },
    };
}

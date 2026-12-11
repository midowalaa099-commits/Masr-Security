export function chipScroller() {
    let viewport;
    let observer;
    let frame;
    let offset = 0;
    let rtl = false;
    const maximum = () => Math.max(0, viewport.scrollWidth - viewport.clientWidth);

    return {
        canLeft: false, canRight: false,
        init() {
            this.$nextTick(() => {
                viewport = this.$refs.viewport;
                rtl = viewport.dataset.chipDirection === 'rtl';
                this.restore(Number(viewport.dataset.chipOffset ?? 0));
                observer = new ResizeObserver(() => {
                    cancelAnimationFrame(frame);
                    frame = requestAnimationFrame(() => this.restore(offset));
                });
                observer.observe(viewport);
                observer.observe(this.$refs.track);
            });
        },
        destroy() { observer?.disconnect(); cancelAnimationFrame(frame); },
        update() {
            if (!viewport) return;
            const position = Math.min(maximum(), Math.max(0, viewport.scrollLeft));
            offset = rtl ? maximum() - position : position;
            this.canLeft = position > 1;
            this.canRight = position < maximum() - 1;
        },
        restore(position) {
            if (!viewport) viewport = this.$refs.viewport;
            rtl = viewport.dataset.chipDirection === 'rtl';
            offset = Math.min(maximum(), Math.max(0, position));
            viewport.scrollLeft = rtl ? maximum() - offset : offset;
            this.update();
        },
        move(direction) {
            viewport.scrollTo({
                left: Math.min(maximum(), Math.max(0, viewport.scrollLeft + direction * viewport.clientWidth * 0.7)),
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
            });
        },
    };
}

export function categoryMenu() {
    let timer;
    let observer;
    let reposition;
    let hovered = false;

    return {
        open: false, maxHeight: 320,
        init() {
            reposition = () => { if (this.open) this.measure(); };
            window.addEventListener('resize', reposition);
            window.addEventListener('scroll', reposition, { passive: true });
            window.visualViewport?.addEventListener('resize', reposition);
            observer = new ResizeObserver(reposition);
            observer.observe(this.$root.closest('header'));
        },
        destroy() {
            clearTimeout(timer); observer.disconnect();
            window.removeEventListener('resize', reposition);
            window.removeEventListener('scroll', reposition);
            window.visualViewport?.removeEventListener('resize', reposition);
        },
        show(focus = false, hover = false) {
            clearTimeout(timer); hovered = hover; this.open = true;
            this.$nextTick(() => { this.measure(); if (focus) this.$refs.panel.querySelector('a')?.focus(); });
        },
        toggle(event) {
            if (this.open && hovered && event.detail > 0) { hovered = false; return; }
            if (this.open) this.close(); else this.show();
        },
        scheduleClose() {
            clearTimeout(timer);
            timer = setTimeout(() => { if (!this.$root.contains(document.activeElement)) this.close(); }, 120);
        },
        close(focus = false) {
            clearTimeout(timer);
            if (!this.open) return;
            this.open = false; hovered = false;
            if (focus) this.$refs.trigger.focus();
        },
        measure() {
            const viewport = window.visualViewport;
            const bottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
            this.maxHeight = Math.max(0, Math.floor(bottom - this.$refs.panel.getBoundingClientRect().top - 16));
        },
    };
}

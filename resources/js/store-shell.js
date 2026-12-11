export function storeShell() {
    let trigger;
    let previousOverflow;
    let background = [];
    return {
        mobileOpen: false, searchOpen: false,
        openMenu(event) {
            trigger = event.currentTarget; previousOverflow = document.body.style.overflow;
            this.mobileOpen = true; document.body.style.overflow = 'hidden';
            background = [...document.querySelectorAll('body > header, body > main, body > footer')].map(element => ({ element, inert: element.inert }));
            background.forEach(({ element }) => { element.inert = true; });
            this.$nextTick(() => this.$refs.mobileDrawer.querySelector('button').focus());
        },
        closeMenu() { if (!this.mobileOpen) return; this.mobileOpen = false; document.body.style.overflow = previousOverflow ?? ''; background.forEach(({ element, inert }) => { element.inert = inert; }); trigger?.focus(); },
        trapMenu(event) {
            if (!this.mobileOpen || event.key !== 'Tab') return;
            const controls = [...this.$refs.mobileDrawer.querySelectorAll('a, button, summary, input')].filter(element => element.getClientRects().length);
            const first = controls[0], last = controls.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        },
    };
}

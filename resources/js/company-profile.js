export function companyProfile(pages, pageLabel) {
    return {
        pages,
        active: 0,
        isOpen: false,
        trigger: null,
        previousOverflow: '',
        get page() {
            return this.pages[this.active];
        },
        get label() {
            return pageLabel.replace(':number', this.active + 1).replace(':total', this.pages.length);
        },
        open(index, trigger) {
            this.active = index;
            this.trigger = trigger;
            this.isOpen = true;
            this.$refs.viewer.showModal();
            this.previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        },
        move(direction) {
            this.active = (this.active + direction + this.pages.length) % this.pages.length;
            this.$refs.pageScroll.scrollTop = 0;
        },
        close() {
            this.$refs.viewer.close();
        },
        restoreFocus() {
            this.isOpen = false;
            document.body.style.overflow = this.previousOverflow;
            this.trigger?.focus();
        },
    };
}

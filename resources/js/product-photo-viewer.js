/**
 * Product photo gallery: thumbnails switch the main photo, and the main photo opens a
 * full-screen viewer where a click zooms to 2x around the clicked point.
 */
export function productPhotoViewer(images, counterLabel) {
    return {
        images,
        active: 0,
        zoomed: false,
        trigger: null,
        previousOverflow: '',
        get image() {
            return this.images[this.active];
        },
        get counter() {
            return counterLabel.replace(':current', this.active + 1).replace(':total', this.images.length);
        },
        open(trigger) {
            this.trigger = trigger;
            this.zoomed = false;
            this.$refs.viewer.showModal();
            this.previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        },
        close() {
            this.$refs.viewer.close();
        },
        onClose() {
            this.zoomed = false;
            document.body.style.overflow = this.previousOverflow;
            this.trigger?.focus();
        },
        move(direction) {
            this.zoomed = false;
            this.active = (this.active + direction + this.images.length) % this.images.length;
        },
        toggleZoom(event = null) {
            const stage = this.$refs.stage;
            const photo = this.$refs.photo;
            const rect = photo.getBoundingClientRect();
            // Remember where on the photo the click landed so the zoomed view centres on it.
            const x = event ? (event.clientX - rect.left) / rect.width : 0.5;
            const y = event ? (event.clientY - rect.top) / rect.height : 0.5;
            this.zoomed = ! this.zoomed;
            if (this.zoomed) {
                this.$nextTick(() => {
                    stage.scrollLeft = x * photo.offsetWidth - stage.clientWidth / 2;
                    stage.scrollTop = y * photo.offsetHeight - stage.clientHeight / 2;
                });
            }
        },
    };
}

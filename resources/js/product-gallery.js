export function productGallery(images, options) {
    return {
        images,
        saving: false,
        error: '',
        async move(id, delta) {
            if (this.saving) return;
            const index = this.images.findIndex(image => image.id === id);
            const target = index + delta;
            if (target < 0 || target >= this.images.length) return;
            const previous = [...this.images];
            const [image] = this.images.splice(index, 1);
            this.images.splice(target, 0, image);
            this.saving = true;
            this.error = '';
            try {
                const response = await fetch(options.reorderUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': options.csrf, Accept: 'application/json' },
                    body: JSON.stringify({ product_id: options.productId, ids: this.images.map(image => image.id) }),
                });
                if (!response.ok || !(await response.json()).ok) throw new Error(options.errorMessage);
            } catch {
                this.images = previous;
                this.error = options.errorMessage;
            } finally {
                this.saving = false;
            }
        },
    };
}

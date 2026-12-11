export function catalogSelection(config) {
    const key = `catalog-selection:${config.entity}`;
    const fingerprint = JSON.stringify(config.filters);
    return {
        ...config, selected: [], allMatching: false, action: '',
        init() {
            try { const saved = JSON.parse(sessionStorage.getItem(key)); if (saved?.fingerprint === fingerprint) { this.selected = saved.selected; this.allMatching = saved.allMatching; } } catch { /* Storage is optional. */ }
            this.$watch('selected', () => this.save()); this.$watch('allMatching', () => this.save());
            this.sync();
            this.$root.parentElement.querySelectorAll('[data-catalog-id]').forEach(input => {
                input.addEventListener('change', () => { this.allMatching = false; const id = Number(input.dataset.catalogId); this.selected = input.checked ? [...new Set([...this.selected, id])] : this.selected.filter(value => value !== id); this.sync(); });
            });
        },
        get count() { return this.allMatching ? this.total : this.selected.length; },
        sync() { this.$root.parentElement.querySelectorAll('[data-catalog-id]').forEach(input => { input.checked = this.allMatching || this.selected.includes(Number(input.dataset.catalogId)); }); },
        togglePage(checked) { this.allMatching = false; this.selected = checked ? [...new Set([...this.selected, ...this.pageIds])] : this.selected.filter(id => !this.pageIds.includes(id)); this.sync(); },
        selectAll() { this.allMatching = true; this.selected = []; this.sync(); },
        clear() { this.allMatching = false; this.selected = []; this.sync(); },
        save() { try { sessionStorage.setItem(key, JSON.stringify({ fingerprint, selected: this.selected, allMatching: this.allMatching })); } catch { /* Selection still works without storage. */ } },
    };
}

export function catalogCompleted(entity) {
    return { init() { try { sessionStorage.removeItem(`catalog-selection:${entity}`); } catch { /* Storage is optional. */ } } };
}

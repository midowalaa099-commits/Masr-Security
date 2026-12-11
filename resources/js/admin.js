import Alpine from './alpine';

async function initialize() {
    const modules = [];
    if (document.querySelector('[x-data^="productGallery("]')) {
        modules.push(import('./product-gallery').then(({ productGallery }) => Alpine.data('productGallery', productGallery)));
    }
    if (document.querySelector('[x-data^="productCatalog("], [x-data^="packageEditor("]')) {
        modules.push(import('./admin-product-catalog').then(({ productCatalog, packageEditor }) => {
            Alpine.data('productCatalog', productCatalog);
            Alpine.data('packageEditor', packageEditor);
        }));
    }
    if (document.querySelector('[x-data^="catalogSelection("], [x-data^="catalogCompleted("]')) {
        modules.push(import('./catalog-selection').then(({ catalogSelection, catalogCompleted }) => {
            Alpine.data('catalogSelection', catalogSelection);
            Alpine.data('catalogCompleted', catalogCompleted);
        }));
    }
    await Promise.all(modules);
    Alpine.start();
}

initialize().catch(error => console.error('Dashboard controls could not initialize.', error));

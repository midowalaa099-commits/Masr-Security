import Alpine from './alpine';
import { storeShell } from './store-shell';
import { chipScroller, categoryMenu } from './store-navigation';

Alpine.data('storeShell', storeShell);
Alpine.data('chipScroller', chipScroller);
Alpine.data('categoryMenu', categoryMenu);

async function initialize() {
    const modules = [];
    if (document.querySelector('[x-data="shopCatalog"]')) {
        modules.push(import('./shop-catalog').then(({ shopCatalog }) => Alpine.data('shopCatalog', shopCatalog)));
    }
    if (document.querySelector('[x-data^="companyProfile("]')) {
        modules.push(import('./company-profile').then(({ companyProfile }) => Alpine.data('companyProfile', companyProfile)));
    }
    await Promise.all(modules);
    Alpine.start();
}

initialize().catch(error => console.error('Store controls could not initialize.', error));

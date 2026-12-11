import Alpine from './alpine';
import { storeShell } from './store-shell';
import { chipScroller, categoryMenu } from './store-navigation';

Alpine.data('storeShell', storeShell);
Alpine.data('chipScroller', chipScroller);
Alpine.data('categoryMenu', categoryMenu);

/** Ticks the home hero's Cairo-time camera timestamp; plain JS because the home <main> is x-ignore. */
const cameraClock = document.querySelector('[data-camera-clock]');
if (cameraClock && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const format = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Africa/Cairo', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    setInterval(() => { cameraClock.textContent = format.format(new Date()).replace(',', ''); }, 1000);
}

async function initialize() {
    const modules = [];
    if (document.querySelector('[x-data="shopCatalog"]')) {
        modules.push(import('./shop-catalog').then(({ shopCatalog }) => Alpine.data('shopCatalog', shopCatalog)));
    }
    if (document.querySelector('[x-data^="companyProfile("]')) {
        modules.push(import('./company-profile').then(({ companyProfile }) => Alpine.data('companyProfile', companyProfile)));
    }
    if (document.querySelector('[x-data^="productPhotoViewer("]')) {
        modules.push(import('./product-photo-viewer').then(({ productPhotoViewer }) => Alpine.data('productPhotoViewer', productPhotoViewer)));
    }
    await Promise.all(modules);
    Alpine.start();
}

initialize().catch(error => console.error('Store controls could not initialize.', error));

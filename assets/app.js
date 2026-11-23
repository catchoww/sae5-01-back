import './styles/app.css';

/** « Imprimer » on the poster of a QR code riddle: the print stylesheet keeps the poster alone. */
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-print]')) {
        window.print();
    }
});

/**
 * « Ma position » in the form of a position riddle: fills the point to reach with the
 * browser's position. The browser asks first, and only gives it on HTTPS or localhost.
 */
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-fill-position]');
    if (!button) {
        return;
    }

    const form = button.closest('form');
    const latitude = form.querySelector('[data-position="latitude"]');
    const longitude = form.querySelector('[data-position="longitude"]');
    const status = form.querySelector('[data-position-status]');

    if (!('geolocation' in navigator)) {
        status.textContent = 'Ce navigateur ne donne pas sa position : saisis les coordonnées.';
        return;
    }

    button.disabled = true;
    status.textContent = 'Recherche de ta position…';
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            latitude.value = coords.latitude.toFixed(7);
            longitude.value = coords.longitude.toFixed(7);
            latitude.dispatchEvent(new Event('change', { bubbles: true }));
            status.textContent = `Position trouvée, à ${Math.round(coords.accuracy)} m près.`;
            button.disabled = false;
        },
        (error) => {
            status.textContent = error.code === error.PERMISSION_DENIED
                ? 'Le navigateur a refusé de donner ta position.'
                : 'Position introuvable pour le moment : réessaie, ou saisis les coordonnées.';
            button.disabled = false;
        },
        { enableHighAccuracy: true, timeout: 15000 },
    );
});

/** The map of a halte, on the riddle forms only: MapLibre stays off the other pages. */
const halteMap = document.querySelector('[data-halte-map]');
if (halteMap) {
    import('./halte_map.js').then(({ mountHalteMap }) => mountHalteMap(halteMap));
}

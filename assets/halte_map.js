import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';

const OPENFREEMAP = 'https://tiles.openfreemap.org';
const ZONE_SOURCE = 'zone';
const METERS_PER_DEGREE = 111_320;
/** The IUT, where the map opens before anything is placed on it. */
const CAMPUS = [4.0628, 49.2414];

function paletteColor(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();
}

function byClass(...classes) {
    return [
        'all',
        ['match', ['get', 'class'], classes, true, false],
        ['match', ['get', 'brunnel'], ['tunnel'], false, true],
    ];
}

function widthByZoom(at14, at19) {
    return ['interpolate', ['exponential', 1.4], ['zoom'], 12, at14 / 4, 14, at14, 19, at19];
}

/**
 * The player map's style (front, riddleMapStyle.ts): OpenStreetMap data on the OpenFreeMap tiles,
 * free and without a key, in the palette. Only the zone of the point to reach is added here.
 */
function halteMapStyle() {
    const ink = paletteColor('ink');
    const paper = paletteColor('paper');
    const sand = paletteColor('sand');
    const parchment = paletteColor('parchment');
    const foam = paletteColor('foam');
    const sea = paletteColor('sea');
    const verdigris = paletteColor('verdigris');
    const vermilion = paletteColor('vermilion');
    const frenchName = ['coalesce', ['get', 'name:fr'], ['get', 'name']];

    const roads = [
        { id: 'service', classes: ['service', 'track'], color: paper, at14: 1.5, at19: 9 },
        { id: 'minor', classes: ['minor'], color: paper, at14: 3, at19: 18 },
        { id: 'secondary', classes: ['secondary', 'tertiary'], color: sand, at14: 5, at19: 24 },
        { id: 'primary', classes: ['primary', 'trunk', 'motorway'], color: sand, at14: 7, at19: 30 },
    ];

    return {
        version: 8,
        glyphs: `${OPENFREEMAP}/fonts/{fontstack}/{range}.pbf`,
        sources: {
            openmaptiles: { type: 'vector', url: `${OPENFREEMAP}/planet` },
            [ZONE_SOURCE]: { type: 'geojson', data: { type: 'FeatureCollection', features: [] } },
        },
        layers: [
            { id: 'land', type: 'background', paint: { 'background-color': parchment } },
            {
                id: 'green', type: 'fill', source: 'openmaptiles', 'source-layer': 'landcover',
                filter: ['match', ['get', 'class'], ['grass', 'wood', 'farmland'], true, false],
                paint: { 'fill-color': verdigris, 'fill-opacity': 0.16 },
            },
            { id: 'park', type: 'fill', source: 'openmaptiles', 'source-layer': 'park', paint: { 'fill-color': verdigris, 'fill-opacity': 0.16 } },
            {
                id: 'water', type: 'fill', source: 'openmaptiles', 'source-layer': 'water',
                filter: ['!=', ['get', 'brunnel'], 'tunnel'],
                paint: { 'fill-color': foam, 'fill-outline-color': sea },
            },
            {
                id: 'building', type: 'fill', source: 'openmaptiles', 'source-layer': 'building', minzoom: 14,
                paint: { 'fill-color': ink, 'fill-opacity': 0.07 },
            },
            {
                id: 'path', type: 'line', source: 'openmaptiles', 'source-layer': 'transportation', minzoom: 15,
                filter: byClass('path', 'pedestrian'),
                paint: { 'line-color': paper, 'line-width': 1.5, 'line-dasharray': [2, 1.5] },
            },
            ...roads.map(({ id, classes, at14, at19 }) => ({
                id: `${id}-outline`, type: 'line', source: 'openmaptiles', 'source-layer': 'transportation',
                filter: byClass(...classes),
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': ink, 'line-opacity': 0.22, 'line-width': widthByZoom(at14 + 1.5, at19 + 3) },
            })),
            ...roads.map(({ id, classes, color, at14, at19 }) => ({
                id, type: 'line', source: 'openmaptiles', 'source-layer': 'transportation',
                filter: byClass(...classes),
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': color, 'line-width': widthByZoom(at14, at19) },
            })),
            { id: 'zone-fill', type: 'fill', source: ZONE_SOURCE, paint: { 'fill-color': vermilion, 'fill-opacity': 0.14 } },
            { id: 'zone-edge', type: 'line', source: ZONE_SOURCE, paint: { 'line-color': vermilion, 'line-width': 2.5, 'line-dasharray': [2.5, 1.5] } },
            {
                id: 'road-name', type: 'symbol', source: 'openmaptiles', 'source-layer': 'transportation_name', minzoom: 15,
                filter: ['match', ['get', 'class'], ['minor', 'secondary', 'tertiary', 'primary', 'trunk'], true, false],
                layout: {
                    'symbol-placement': 'line', 'text-field': frenchName, 'text-font': ['Noto Sans Bold'],
                    'text-size': 10, 'text-letter-spacing': 0.1, 'text-transform': 'uppercase',
                },
                paint: { 'text-color': ink, 'text-halo-color': paper, 'text-halo-width': 1.2 },
            },
        ],
    };
}

/** The circle of `meters` around `[longitude, latitude]`, as a GeoJSON polygon. */
function circle([longitude, latitude], meters) {
    const latitudeRadians = (latitude * Math.PI) / 180;
    const ring = Array.from({ length: 65 }, (_, index) => {
        const bearing = (index / 64) * 2 * Math.PI;
        return [
            longitude + (meters * Math.sin(bearing)) / (METERS_PER_DEGREE * Math.cos(latitudeRadians)),
            latitude + (meters * Math.cos(bearing)) / METERS_PER_DEGREE,
        ];
    });

    return { type: 'Feature', geometry: { type: 'Polygon', coordinates: [ring] }, properties: {} };
}

/**
 * A map that fills the latitude and longitude fields of the form: click to place the pin, or
 * drag it. The fields stay the source of truth: typing in them moves the pin. With a radius field,
 * a slider sets it and the circle shows the zone where the player's position is accepted.
 */
export function mountHalteMap(container) {
    const form = container.closest('form');
    const latitude = form.querySelector(container.dataset.latitude);
    const longitude = form.querySelector(container.dataset.longitude);
    const radius = container.dataset.radius ? form.querySelector(container.dataset.radius) : null;

    const read = () => {
        const lat = Number.parseFloat(latitude.value);
        const lng = Number.parseFloat(longitude.value);
        return Number.isFinite(lat) && Number.isFinite(lng) ? [lng, lat] : null;
    };

    container.hidden = false;
    const start = read();
    const map = new maplibregl.Map({
        container: container.querySelector('[data-map-canvas]'),
        style: halteMapStyle(),
        center: start ?? CAMPUS,
        zoom: start ? 17 : 15,
        attributionControl: { compact: true },
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }));

    const marker = new maplibregl.Marker({ color: paletteColor('gold'), draggable: true });

    const drawZone = () => {
        const point = read();
        const meters = radius ? Number.parseInt(radius.value, 10) : 0;
        const source = map.getSource(ZONE_SOURCE);
        if (!source) {
            return;
        }
        source.setData(point && meters > 0
            ? circle(point, meters)
            : { type: 'FeatureCollection', features: [] });
    };

    const showPin = () => {
        const point = read();
        if (point) {
            marker.setLngLat(point).addTo(map);
        }
        drawZone();
    };

    const place = ({ lng, lat }) => {
        latitude.value = lat.toFixed(7);
        longitude.value = lng.toFixed(7);
        showPin();
    };

    map.on('load', showPin);
    map.on('click', (event) => place(event.lngLat));
    marker.on('dragend', () => place(marker.getLngLat()));

    // Typed by hand, or filled by « Ma position »: the pin follows and the map goes there.
    for (const field of [latitude, longitude]) {
        field.addEventListener('change', () => {
            showPin();
            const point = read();
            if (point) {
                map.easeTo({ center: point, zoom: Math.max(map.getZoom(), 17) });
            }
        });
    }

    if (radius) {
        const slider = container.querySelector('[data-radius-slider]');
        const range = slider.querySelector('input');
        const output = slider.querySelector('output');
        const show = () => {
            output.textContent = `${radius.value || '–'} m`;
        };

        slider.hidden = false;
        range.value = radius.value || '50';
        show();
        range.addEventListener('input', () => {
            radius.value = range.value;
            show();
            drawZone();
        });
        radius.addEventListener('input', () => {
            range.value = radius.value;
            show();
            drawZone();
        });
    }
}

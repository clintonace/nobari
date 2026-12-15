/*
 * Homepage hero: a dotted globe with breathing pointers on Germany and Africa.
 *
 * - At rest it faces Germany and Africa. While a mouse or pen is over it, it sways
 *   east and west, never so far that either pointer leaves the visible side, and
 *   eases back to the centre when the pointer leaves.
 * - It only draws frames while it is moving, and never moves under
 *   prefers-reduced-motion (the pointers then stop breathing too, see app.css).
 * - Land dots come from resources/js/globe-dots.js (Natural Earth, ~2 KB).
 * - Colours follow the site theme (--fg for land, --accent for the rim and pointers).
 * - Loaded on demand by app.js, only on pages with [data-globe].
 */
import dots from './globe-dots.js';
import { gridRows } from './globe-grid.js';

const DEG = Math.PI / 180;

/** Breathing pointers: [latitude, longitude], north and east positive. */
const PINS = [
    { name: 'germany', lat: 51.2, lon: 10.4 },
    { name: 'africa', lat: 2, lon: 20 },
];

const HOME = -15 * DEG; // 15°E, between the two pointers, faces the viewer
const TILT = 25 * DEG; // look down from 25°N, between Germany (51°N) and central Africa (2°N)
const SWAY = 35 * DEG; // furthest the globe turns either way while hovered
const PERIOD = 7; // seconds for one full sway east and back
const EASE = 2.5; // how quickly the sway builds up and dies down

/** [x, y, z] on the unit sphere for a latitude and longitude in degrees. */
function vector(lat, lon) {
    const phi = lat * DEG;
    const lambda = lon * DEG;
    return [Math.cos(phi) * Math.sin(lambda), Math.sin(phi), Math.cos(phi) * Math.cos(lambda)];
}

/** Unit vectors for every land dot, flattened. */
function landPoints() {
    const bytes = Uint8Array.from(atob(dots), (c) => c.charCodeAt(0));
    const points = [];
    let bit = 0;

    for (const { lat, count } of gridRows()) {
        for (let j = 0; j < count; j++, bit++) {
            if (bytes[bit >> 3] & (1 << (bit & 7))) points.push(...vector(lat, -180 + ((j + 0.5) * 360) / count));
        }
    }

    return Float32Array.from(points);
}

export function initGlobe(container) {
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    canvas.className = 'globe-canvas';
    container.prepend(canvas);

    const pins = PINS.map((pin) => {
        const element = document.createElement('span');
        element.className = 'globe-pin';
        element.dataset.pin = pin.name;
        element.setAttribute('aria-hidden', 'true');
        container.append(element);
        return { ...pin, at: vector(pin.lat, pin.lon), element };
    });

    const context = canvas.getContext('2d');
    const points = landPoints();
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    let size = 0;
    let colours = { land: '#000', rim: '#000' };
    let rotation = HOME;
    let amount = 0; // 0 = at rest, 1 = full sway
    let hovered = false;
    let phase = 0;
    let frame = 0;
    let last = 0;

    function readColours() {
        const style = getComputedStyle(container);
        colours = {
            land: style.getPropertyValue('--fg').trim() || style.color,
            rim: style.getPropertyValue('--accent').trim() || style.color,
        };
    }

    function resize() {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        size = container.clientWidth;
        canvas.width = Math.round(size * ratio);
        canvas.height = Math.round(size * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw();
    }

    /** Spin around the poles, then tilt towards the viewer. Returns [x, y, z]. */
    function project(x0, y0, z0) {
        const sinR = Math.sin(rotation);
        const cosR = Math.cos(rotation);
        const x = x0 * cosR + z0 * sinR;
        const z1 = z0 * cosR - x0 * sinR;
        return [x, y0 * Math.cos(TILT) - z1 * Math.sin(TILT), y0 * Math.sin(TILT) + z1 * Math.cos(TILT)];
    }

    function draw() {
        if (!size) return;

        const centre = size / 2;
        const radius = size * 0.44;
        const dot = Math.max(0.9, size / 340);

        context.clearRect(0, 0, size, size);

        // Rim of the sphere.
        context.globalAlpha = 0.25;
        context.strokeStyle = colours.rim;
        context.lineWidth = 1;
        context.beginPath();
        context.arc(centre, centre, radius, 0, Math.PI * 2);
        context.stroke();

        context.fillStyle = colours.land;
        for (let i = 0; i < points.length; i += 3) {
            const [x, y, z] = project(points[i], points[i + 1], points[i + 2]);
            // Far side very faint, so the globe reads as transparent.
            context.globalAlpha = z > 0 ? 0.14 + 0.46 * z : 0.05;
            const r = z > 0 ? dot * (0.7 + 0.3 * z) : dot * 0.6;
            context.fillRect(centre + x * radius - r, centre - y * radius - r, r * 2, r * 2);
        }
        context.globalAlpha = 1;

        // Pointers: placed in percent, so they stay put when the box resizes.
        for (const pin of pins) {
            const [x, y, z] = project(...pin.at);
            pin.element.style.left = `${((centre + x * radius) / size) * 100}%`;
            pin.element.style.top = `${((centre - y * radius) / size) * 100}%`;
            pin.element.style.opacity = z > 0.02 ? String(Math.min(1, z * 6)) : '0';
        }
    }

    function tick(now) {
        const seconds = Math.min((now - last) / 1000, 0.05);
        last = now;

        amount += ((hovered ? 1 : 0) - amount) * Math.min(1, seconds * EASE);
        phase += (seconds * Math.PI * 2) / PERIOD;
        rotation = HOME - SWAY * amount * Math.sin(phase);
        draw();

        if (hovered || amount > 0.002) {
            frame = requestAnimationFrame(tick);
        } else {
            frame = 0;
            phase = 0;
            rotation = HOME;
            draw();
        }
    }

    function sway(on) {
        hovered = on && !reduceMotion.matches;
        if (!frame && hovered) {
            last = performance.now();
            frame = requestAnimationFrame(tick);
        }
    }

    container.addEventListener('pointerenter', (event) => event.pointerType !== 'touch' && sway(true));
    container.addEventListener('pointerleave', () => sway(false));
    reduceMotion.addEventListener?.('change', () => sway(false));

    // Theme switch: recolour.
    new MutationObserver(() => {
        readColours();
        draw();
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    new ResizeObserver(resize).observe(container);

    readColours();
    resize();
    container.dataset.globeReady = '';
}

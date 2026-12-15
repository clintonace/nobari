/**
 * The dot grid shared by the globe (resources/js/globe.js) and its data builder
 * (scripts/build-globe-dots.mjs). Change it only together with a rebuild of the data.
 */
export const GRID = { step: 2, minLat: -56, maxLat: 82 };

/** Rows from south to north, each with an even number of points around the globe. */
export function gridRows() {
    const rows = [];
    for (let lat = GRID.minLat; lat <= GRID.maxLat; lat += GRID.step) {
        rows.push({ lat, count: Math.max(1, Math.round((360 * Math.cos((lat * Math.PI) / 180)) / GRID.step)) });
    }
    return rows;
}

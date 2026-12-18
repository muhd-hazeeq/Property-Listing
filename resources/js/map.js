/**
 * Leaflet set up for this app. Pages that show a map import from here, and
 * Vite puts Leaflet in those pages' own chunks, so other pages don't
 * download it.
 */
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'

// Leaflet finds its marker images by a path guessed from its CSS file,
// which breaks once Vite has bundled everything. Importing the images
// gives Vite's real URLs instead. The guessed folder would still be put in
// front of them by _getIconUrl, so that method is removed first.
delete L.Icon.Default.prototype._getIconUrl
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
})

// Roughly the whole country, for maps with nothing to centre on.
export const MALAYSIA_BOUNDS = [[0.85, 99.6], [7.4, 119.3]]

/**
 * Creates a map in an element and adds the OpenStreetMap tiles. Their
 * licence requires the attribution line shown in the corner.
 */
export function createMap(element, options = {}) {
    const map = L.map(element, { scrollWheelZoom: false, ...options })

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map)

    return map
}

export { L }

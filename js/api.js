/**
 * API.JS
 * 
 * Ce module gère toutes les interactions avec les APIs externes et internes.
 * Il expose des fonctions asynchrones pour récupérer les données.
 */

/**
 * Récupère une ville aléatoire et ses coordonnées depuis notre API PHP.
 * @returns {Promise<Object>} Les données de la ville (nom, lat, lon...)
 */
export async function fetchRandomCity() {
    try {
        const response = await fetch('api/geoguessr.php');
        
        if (!response.ok) {
             return { error: `HTTP Error ${response.status}` };
        }

        const data = await response.json();

        if (data.error) {
            console.error('API Error:', data.error);
            return { error: data.error };
        }

        return data;
    } catch (error) {
        console.error('Fetch error:', error);
        return { error: error.message };
    }
}

/**
 * Cherche une image sur Wikipedia via le nom de la ville.
 * @param {string} cityName 
 * @returns {Promise<string|null>} L'URL de l'image ou null
 */
export async function fetchWikiImage(cityName) {
    const apiUrl = `https://en.wikipedia.org/w/api.php?action=query&titles=${encodeURIComponent(cityName)}&prop=pageimages&format=json&pithumbsize=500&origin=*`;
    
    try {
        const res = await fetch(apiUrl);
        const data = await res.json();
        const pages = data.query.pages;
        const pageId = Object.keys(pages)[0];
        
        if (pageId !== "-1" && pages[pageId].thumbnail) {
            return pages[pageId].thumbnail.source;
        }
        return null;
    } catch (e) {
        console.warn(`Could not fetch image for ${cityName}`, e);
        return null;
    }
}

/**
 * Cherche une image sur Wikipedia via les coordonnées GPS (Geosearch).
 * @param {string} lat 
 * @param {string} lon 
 * @returns {Promise<string|null>} L'URL de l'image ou null
 */
export async function fetchWikiImageByCoords(lat, lon) {
    const apiUrl = `https://en.wikipedia.org/w/api.php?action=query&list=geosearch&gscoord=${lat}|${lon}&gsradius=10000&gslimit=1&format=json&origin=*`;
    try {
        const res = await fetch(apiUrl);
        const data = await res.json();
        if (data.query && data.query.geosearch && data.query.geosearch.length > 0) {
            const pageId = data.query.geosearch[0].pageid;
            const imgUrl = `https://en.wikipedia.org/w/api.php?action=query&pageids=${pageId}&prop=pageimages&format=json&pithumbsize=500&origin=*`;
            const imgRes = await fetch(imgUrl);
            const imgData = await imgRes.json();
            const pages = imgData.query.pages;
            
            if (pages[pageId].thumbnail) {
                return pages[pageId].thumbnail.source;
            }
        }
        return null;
    } catch (e) {
        return null;
    }
}

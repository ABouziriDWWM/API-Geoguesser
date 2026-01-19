/**
 * UI.JS
 * 
 * Ce module gère la manipulation du DOM (Interface Utilisateur).
 * Il exporte des fonctions pour créer des cartes, afficher la modale, etc.
 */

// Sélection des éléments DOM une seule fois
export const elements = {
    gameBoard: document.getElementById('game-board'),
    refreshBtn: document.getElementById('refresh-btn'),
    modal: document.getElementById('result-modal'),
    closeModal: document.querySelector('.close'),
    cityName: document.getElementById('city-name'),
    fullLocation: document.getElementById('full-location'),
    mapContainer: document.getElementById('map-container')
};

/**
 * Affiche le loader dans le plateau de jeu.
 */
export function showLoader() {
    elements.gameBoard.innerHTML = '<div class="loader">Chargement des destinations mystères...</div>';
}

/**
 * Affiche un message d'erreur dans le plateau de jeu.
 * @param {string} message 
 */
export function showError(message) {
    elements.gameBoard.innerHTML = `<p class="error-msg">${message}</p>`;
}

/**
 * Vide le plateau de jeu.
 */
export function clearBoard() {
    elements.gameBoard.innerHTML = '';
}

/**
 * Crée une carte de jeu et l'ajoute au plateau.
 * @param {Object} data Données de la ville et de l'image
 * @param {Function} onClickCallback Fonction à appeler au clic sur la carte
 */
export function createCard(data, onClickCallback) {
    const card = document.createElement('div');
    card.className = 'card';
    
    // Image par défaut si aucune image n'a été trouvée
    const imgSrc = data.image ? data.image : 'https://images.unsplash.com/photo-1480714378408-67cf0d13bc1b?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=60';

    card.innerHTML = `
        <img src="${imgSrc}" alt="Ville mystère" class="card-image">
        <div class="card-overlay">
            <h3>???</h3>
            <p>Cliquez pour révéler</p>
        </div>
    `;

    card.addEventListener('click', () => {
        onClickCallback(data);
    });

    elements.gameBoard.appendChild(card);
}

/**
 * Affiche la modale de résultat avec les détails de la ville.
 * @param {Object} data Données de la ville
 */
export function showResultModal(data) {
    elements.cityName.textContent = data.target_city;
    elements.fullLocation.textContent = data.full_name || "Localisation inconnue";
    
    // Intégrer la carte OpenStreetMap
    if (data.location && data.location.lat && data.location.lon) {
        const lat = data.location.lat;
        const lon = data.location.lon;
        elements.mapContainer.innerHTML = `
            <iframe 
                width="100%" 
                height="100%" 
                frameborder="0" 
                scrolling="no" 
                marginheight="0" 
                marginwidth="0" 
                src="https://www.openstreetmap.org/export/embed.html?bbox=${parseFloat(lon)-0.1},${parseFloat(lat)-0.1},${parseFloat(lon)+0.1},${parseFloat(lat)+0.1}&layer=mapnik&marker=${lat},${lon}" 
                style="border: 1px solid black">
            </iframe>
            <br/>
            <small><a href="https://www.openstreetmap.org/?mlat=${lat}&mlon=${lon}#map=12/${lat}/${lon}" target="_blank">Voir en plus grand</a></small>
        `;
    } else {
        elements.mapContainer.innerHTML = '<p>Carte non disponible</p>';
    }

    elements.modal.style.display = 'block';
}

/**
 * Cache la modale.
 */
export function hideModal() {
    elements.modal.style.display = 'none';
}

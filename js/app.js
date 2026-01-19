/**
 * APP.JS
 * 
 * Contrôleur principal de l'application.
 * Fait le lien entre le module API et le module UI.
 */

import * as API from './api.js';
import * as UI from './ui.js';

document.addEventListener('DOMContentLoaded', () => {
    // Initialisation du jeu
    initGame();

    // Événements globaux
    UI.elements.refreshBtn.addEventListener('click', loadNewGame);
    UI.elements.closeModal.addEventListener('click', UI.hideModal);
    
    // Fermer la modale au clic extérieur
    window.addEventListener('click', (event) => {
        if (event.target == UI.elements.modal) {
            UI.hideModal();
        }
    });
});

let nextBatchPromise = null;

/**
 * Lance le chargement initial du jeu
 */
function initGame() {
    loadNewGame();
}

/**
 * Prépare le prochain lot de villes en arrière-plan
 */
function preloadNextBatch() {
    console.log("Preloading next batch...");
    nextBatchPromise = fetchBatch(3);
}

/**
 * Récupère un lot de X villes (séquentiellement)
 */
async function fetchBatch(count) {
    const results = [];
    for (let i = 0; i < count; i++) {
        const result = await loadSingleCity();
        results.push(result);
        if (i < count - 1) {
            await new Promise(r => setTimeout(r, 500));
        }
    }
    return results;
}

/**
 * Charge une nouvelle série de villes
 */
async function loadNewGame() {
    UI.showLoader();
    
    let results;

    // Si un préchargement est en cours ou terminé, on l'utilise
    if (nextBatchPromise) {
        console.log("Using preloaded batch");
        results = await nextBatchPromise;
        nextBatchPromise = null; // Reset pour le suivant
    } else {
        // Sinon (premier chargement ou clic trop rapide), on charge en direct
        console.log("Fetching fresh batch");
        results = await fetchBatch(3);
    }

    // On lance TOUT DE SUITE le préchargement suivant pendant que l'utilisateur joue
    preloadNextBatch();

    try {
        UI.clearBoard();
        
        let successCount = 0;
        results.forEach(data => {
            if (data && !data.error) {
                UI.createCard(data, handleCardClick);
                successCount++;
            }
        });

        if (successCount === 0) {
            const firstError = results[0] && results[0].error ? results[0].error : "Impossible de charger les destinations.";
            UI.showError(`Erreur : ${firstError}<br>Vérifiez que le serveur WAMP est lancé et que la base de données est accessible.`);
        }

    } catch (error) {
        console.error('Critical error:', error);
        UI.showError('Une erreur critique est survenue.');
    }
}

/**
 * Récupère les données complètes (ville + image) pour une seule carte
 */
async function loadSingleCity() {
    // 1. Récupérer la ville depuis le backend
    const cityData = await API.fetchRandomCity();
    
    if (cityData.error) {
        return cityData;
    }

    // 2. Récupérer l'image (Wikipedia ou Fallback)
    let imageUrl = await API.fetchWikiImage(cityData.target_city);
    
    if (!imageUrl && cityData.location && cityData.location.lat) {
        imageUrl = await API.fetchWikiImageByCoords(cityData.location.lat, cityData.location.lon);
    }

    return {
        ...cityData,
        image: imageUrl
    };
}

/**
 * Gère le clic sur une carte
 */
function handleCardClick(data) {
    UI.showResultModal(data);
}

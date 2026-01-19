# Rapport de Fonctionnement : API Geoguessr PHP

Ce rapport détaille le fonctionnement technique de l'API Geoguessr que nous avons mise en place. Le système permet de récupérer aléatoirement une ville depuis une base de données locale et d'obtenir ses coordonnées géographiques via une API externe.

## 1. Architecture Globale

Le projet repose sur trois composants principaux :
1.  **MySQL (Base de données)** : Stocke la liste des villes (importées depuis un fichier CSV).
2.  **PHP (Back-end)** : 
    *   Le script d'installation (`setup_db.php`) initialise la base de données.
    *   Le script de l'API (`geoguessr.php`) interroge la base de données et communique avec l'extérieur.
3.  **Nominatim (API Externe)** : Service d'OpenStreetMap interrogé via `cURL` pour obtenir les coordonnées GPS (latitude/longitude).

---

## 2. Fonctionnement Détaillé

### Étape 1 : Initialisation de la Base de Données (`setup_db.php`)

Ce script doit être exécuté une seule fois pour préparer l'environnement.

**Ce qu'il fait :**
1.  **Connexion** : Il tente de se connecter au serveur MySQL local (WAMP) sur les ports standards (3306, 3307 ou 3308).
2.  **Création** :
    *   Il crée la base de données `geoguessr_db` si elle n'existe pas.
    *   Il crée la table `cities` avec les colonnes `id`, `name`, et `area_code`.
3.  **Importation** :
    *   Il lit le fichier `Cities.csv`.
    *   Il insère chaque ville dans la table `cities` via des requêtes préparées (pour la sécurité et la performance).

**Code clé :**
```php
// Lecture du CSV et insertion
while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    $stmt->execute([':name' => $data[0], ':area_code' => $data[1]]);
}
```

### Étape 2 : L'API Geoguessr (`geoguessr.php`)

C'est le point d'entrée que le client (navigateur ou application mobile) appelle.

**Ce qu'il fait :**
1.  **Sélection Aléatoire** : Il se connecte à la base de données et exécute une requête SQL pour tirer une ville au hasard.
    ```sql
    SELECT name FROM cities ORDER BY RAND() LIMIT 1
    ```
2.  **Appel Externe (cURL)** : Une fois le nom de la ville obtenu (ex: "Paris"), il construit une requête HTTP vers l'API Nominatim.
    *   Il utilise la librairie `cURL` de PHP pour faire cet appel.
    *   Il configure un `User-Agent` (obligatoire pour Nominatim).
3.  **Traitement et Réponse** :
    *   Il reçoit la réponse JSON de Nominatim contenant la latitude et la longitude.
    *   Il formate ces données dans un JSON propre et renvoie le résultat au client.

**Flux de données :**
`Client` -> `geoguessr.php` -> `MySQL` (Récupère "Paris") -> `geoguessr.php` -> `cURL vers Nominatim` -> `geoguessr.php` -> `Client` (JSON final)

---

## 3. Guide d'Utilisation

### Prérequis
*   Avoir WAMP (ou XAMPP) lancé.
*   Le service MySQL doit être actif (icône verte).

### Installation
1.  Ouvrez votre navigateur.
2.  Lancez le script d'installation :
    `http://localhost/projets/API/setup_db.php`
    *   *Message attendu : "Successfully imported X cities."*

### Utilisation de l'API
1.  Appelez l'API :
    `http://localhost/projets/API/geoguessr.php`
2.  Exemple de réponse JSON reçue :
    ```json
    {
        "target_city": "Tokyo",
        "location": {
            "lat": "35.6895",
            "lon": "139.6917"
        },
        "full_name": "Tokyo, Japan",
        "source": "Nominatim OpenStreetMap"
    }
    ```

## 4. Dépannage

*   **Erreur "Connection refused"** : Vérifiez que WAMP est bien lancé et que le port MySQL (3306 par défaut) n'est pas bloqué par un pare-feu ou une autre application.
*   **Erreur HTTP 403 de Nominatim** : L'API Nominatim bloque parfois les requêtes sans `User-Agent` valide. Modifiez la variable `$userAgent` dans `geoguessr.php` avec votre adresse email réelle.


## CORRECTIONS

Amélioration du chargement des images ( script.js ) :

- J'ai ajouté une stratégie de secours : si Wikipedia ne trouve pas d'image avec le nom de la ville (ce qui arrive souvent pour les petites villes), le script cherche maintenant une image grâce aux coordonnées GPS (via geosearch ).
- J'ai amélioré la gestion des erreurs : si l'API échoue, un message clair s'affichera à la place des cartes vides.


## 5. Résolution du Problème de Nominatim

Le problème venait du fait que l'API Nominatim est actuellement inaccessible depuis votre serveur (erreur "Connection timed out" systématique, probablement due à un blocage IP ou une surcharge temporaire de leur côté).

Pour résoudre cela de manière pérenne, j'ai basculé le service de géocodage sur Open-Meteo , une alternative gratuite, fiable et qui ne nécessite pas de clé API.

Voici ce que j'ai fait :

1. Modification de NominatimService.php : J'ai remplacé l'URL de l'API par celle d'Open-Meteo ( https://geocoding-api.open-meteo.com ).
2. Adaptation du code : J'ai ajusté le traitement des réponses JSON car Open-Meteo a un format différent de Nominatim.
3. Vérification : J'ai testé la nouvelle configuration avec succès (Paris est bien localisé instantanément).
Vous pouvez maintenant rafraîchir le jeu. Les villes devraient charger beaucoup plus vite et vous ne devriez plus tomber systématiquement sur les villes de "secours" (Paris/Londres/NY).
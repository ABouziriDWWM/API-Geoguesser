<?php
// geoguessr.php - Point d'entrée de l'API

// Configuration des en-têtes
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');

// Chargement des dépendances
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../classes/CityRepository.php';
require_once __DIR__ . '/../classes/NominatimService.php';

try {
    // 1. Connexion à la base de données
    $pdo = getDBConnection();

    $cityRepo = new CityRepository($pdo);
    $nominatimService = new NominatimService();
    
    $maxAttempts = 3; // Réduit à 3 pour éviter d'attendre trop longtemps
    $attempts = 0;
    $result = null;
    $lastError = "Unknown error";

    while ($attempts < $maxAttempts) {
        $attempts++;
        
        // 2. Récupération d'une ville aléatoire
        $cityData = $cityRepo->getRandomCity();
        
        if (!$cityData) {
            throw new Exception("No cities found in database. Please run setup_db.php first.");
        }
    
        $randomCity = $cityData['name'];
    
        // 3. Appel au service externe pour les coordonnées
        $locationData = $nominatimService->getCoordinates($randomCity);
    
        // 4. Vérification du résultat
        if ($locationData && !isset($locationData['error'])) {
            // Succès
            $result = [
                "target_city" => $randomCity,
                "location" => [
                    "lat" => $locationData['lat'],
                    "lon" => $locationData['lon']
                ],
                "full_name" => $locationData['display_name'],
                "source" => "Nominatim OpenStreetMap",
                "attempts" => $attempts
            ];
            break; // Sortie de la boucle
        } else {
            // Gestion intelligente du temps d'attente
            if (isset($locationData['error'])) {
                $lastError = $locationData['error'];
                // Si c'est une erreur technique (API down, timeout...), on attend vraiment 1s
                sleep(1); 
            } else {
                $lastError = "Coordinates not found for $randomCity";
                // Si c'est juste "ville non trouvée", on peut réessayer plus vite
                usleep(200000); // 0.2s
            }
        }
    }

    if ($result) {
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        // Fallback : Si tout échoue, on renvoie une ville par défaut aléatoire pour éviter la répétition
        $fallbacks = [
            [
                "target_city" => "Paris",
                "location" => ["lat" => "48.8566", "lon" => "2.3522"],
                "full_name" => "Paris, Île-de-France, France"
            ],
            [
                "target_city" => "London",
                "location" => ["lat" => "51.5074", "lon" => "-0.1278"],
                "full_name" => "London, Greater London, England, United Kingdom"
            ],
            [
                "target_city" => "New York",
                "location" => ["lat" => "40.7128", "lon" => "-74.0060"],
                "full_name" => "New York, United States"
            ],
            [
                "target_city" => "Tokyo",
                "location" => ["lat" => "35.6762", "lon" => "139.6503"],
                "full_name" => "Tokyo, Japan"
            ],
            [
                "target_city" => "Sydney",
                "location" => ["lat" => "-33.8688", "lon" => "151.2093"],
                "full_name" => "Sydney, New South Wales, Australia"
            ],
            [
                "target_city" => "Rio de Janeiro",
                "location" => ["lat" => "-22.9068", "lon" => "-43.1729"],
                "full_name" => "Rio de Janeiro, Brazil"
            ],
            [
                "target_city" => "Cape Town",
                "location" => ["lat" => "-33.9249", "lon" => "18.4241"],
                "full_name" => "Cape Town, Western Cape, South Africa"
            ],
            [
                "target_city" => "Moscow",
                "location" => ["lat" => "55.7558", "lon" => "37.6173"],
                "full_name" => "Moscow, Russia"
            ],
            [
                "target_city" => "Beijing",
                "location" => ["lat" => "39.9042", "lon" => "116.4074"],
                "full_name" => "Beijing, China"
            ],
            [
                "target_city" => "Cairo",
                "location" => ["lat" => "30.0444", "lon" => "31.2357"],
                "full_name" => "Cairo, Egypt"
            ],
            [
                "target_city" => "Mumbai",
                "location" => ["lat" => "19.0760", "lon" => "72.8777"],
                "full_name" => "Mumbai, Maharashtra, India"
            ],
            [
                "target_city" => "Istanbul",
                "location" => ["lat" => "41.0082", "lon" => "28.9784"],
                "full_name" => "Istanbul, Turkey"
            ],
            [
                "target_city" => "Buenos Aires",
                "location" => ["lat" => "-34.6037", "lon" => "-58.3816"],
                "full_name" => "Buenos Aires, Argentina"
            ],
            [
                "target_city" => "Dubai",
                "location" => ["lat" => "25.276987", "lon" => "55.296249"],
                "full_name" => "Dubai, United Arab Emirates"
            ],
            [
                "target_city" => "Singapore",
                "location" => ["lat" => "1.3521", "lon" => "103.8198"],
                "full_name" => "Singapore"
            ]
        ];
        
        $randomFallback = $fallbacks[array_rand($fallbacks)];
        
        $fallbackResult = [
            "target_city" => $randomFallback['target_city'],
            "location" => $randomFallback['location'],
            "full_name" => $randomFallback['full_name'],
            "source" => "Fallback (API Error)",
            "error_details" => "Failed after $attempts attempts. Last error: $lastError"
        ];
        echo json_encode($fallbackResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

} catch (\PDOException $e) {
    // Gestion spécifique des erreurs de base de données
    if ($e->getCode() == 1049) {
        echo json_encode([
            "error" => "Database not found.",
            "hint" => "Please run setup_db.php to create the database."
        ]);
    } else {
        echo json_encode([
            "error" => "Database connection failed: " . $e->getMessage(),
            "hint" => "Ensure WAMP MySQL service is running."
        ]);
    }
} catch (Exception $e) {
    // Gestion des autres erreurs
    echo json_encode(["error" => $e->getMessage()]);
}
?>

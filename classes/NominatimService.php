<?php
class NominatimService {
    // Changement de fournisseur : Open-Meteo au lieu de Nominatim (car bloqué/timeout)
    private $baseUrl = "https://geocoding-api.open-meteo.com/v1/search";
    
    // User-Agent standard
    private $userAgent = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36";

    /**
     * Recherche les coordonnées d'une ville via l'API Open-Meteo Geocoding.
     * @param string $cityName Le nom de la ville
     * @return array|null Les données de localisation ou null en cas d'erreur
     */
    public function getCoordinates($cityName) {
        // Paramètres adaptés pour Open-Meteo
        $url = $this->baseUrl . "?name=" . urlencode($cityName) . "&count=1&language=fr&format=json";
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, $this->userAgent);
        // Referer n'est pas nécessaire pour Open-Meteo mais on peut le laisser
        curl_setopt($ch, CURLOPT_REFERER, 'http://localhost');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept-Language: fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Timeout standard suffisant
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        
        curl_close($ch);

        if ($response === false) {
            return ['error' => "Curl error: " . $curlError];
        }

        if ($httpCode !== 200) {
            return ['error' => "API returned HTTP code: " . $httpCode];
        }

        $data = json_decode($response, true);
        
        // Structure de réponse Open-Meteo : {"results": [...]}
        if (!empty($data) && isset($data['results']) && isset($data['results'][0])) {
            $result = $data['results'][0];
            
            // Construction d'un display_name similaire à Nominatim
            $parts = [];
            if (isset($result['name'])) $parts[] = $result['name'];
            if (isset($result['admin1'])) $parts[] = $result['admin1']; // Région
            if (isset($result['country'])) $parts[] = $result['country']; // Pays
            
            $displayName = implode(", ", $parts);
            
            return [
                "lat" => (string)$result['latitude'], // Cast en string pour compatibilité
                "lon" => (string)$result['longitude'],
                "display_name" => $displayName
            ];
        }

        // Si aucun résultat trouvé
        return ['error' => "City not found"];
    }
}
?>

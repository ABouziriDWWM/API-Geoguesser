<?php
// setup_db.php

require_once __DIR__ . '/../config/db_connect.php';

try {
    // 1. Connexion (sans préciser la DB au début pour pouvoir la créer)
    $pdo = getDBConnection(false);

    // 2. Création de la base de données
    echo "Creating database if not exists...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $db CHARACTER SET $charset COLLATE utf8mb4_unicode_ci");
    echo "Database created or already exists.\n";

    // 3. Sélection de la base
    $pdo->exec("USE $db");

    // 4. Création de la table cities
    echo "Creating table 'cities'...\n";
    $sql = "CREATE TABLE IF NOT EXISTS cities (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    echo "Table 'cities' ready.\n";

    // 5. Importation des données depuis le CSV
    $csvFile = __DIR__ . '/../data/Cities.csv';

    // 4. Import CSV Data
    $stmt = $pdo->query("SELECT COUNT(*) FROM cities");
    $count = $stmt->fetchColumn();
    
    if ($count == 0 && file_exists($csvFile)) {
        echo "Reading CSV file...\n";
        if (($handle = fopen($csvFile, "r")) !== FALSE) {
            $stmt = $pdo->prepare("INSERT INTO cities (name, area_code) VALUES (:name, :area_code)");
            
            // Skip header
            fgetcsv($handle, 1000, ",");
            
            $importCount = 0;
            // Begin transaction for batch insert
            $pdo->beginTransaction();
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (isset($data[0])) {
                    $name = $data[0];
                    
                    $areaCode = isset($data[1]) ? $data[1] : null;
                    
                    $stmt->execute([
                        ':name' => $name,
                        ':area_code' => $areaCode
                    ]);
                    $importCount++;
                }
            }
            $pdo->commit();
            fclose($handle);
            echo "Successfully imported $importCount cities.\n";
        }
    } else {
        if (!file_exists($csvFile)) {
            echo "Error: $csvFile not found.\n";
        } else {
            echo "Table already has data ($count rows). Skipping import.\n";
        }
    }

} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}
?>

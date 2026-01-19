<?php
class CityRepository {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère une ville aléatoire depuis la base de données.
     * @return array|false Les données de la ville ou false si aucune ville trouvée.
     */
    public function getRandomCity() {
        try {
            $stmt = $this->pdo->query("SELECT name FROM cities ORDER BY RAND() LIMIT 1");
            return $stmt->fetch();
        } catch (\PDOException $e) {
            // On pourrait logger l'erreur ici
            return false;
        }
    }
}
?>

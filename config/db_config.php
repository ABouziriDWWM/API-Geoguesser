<?php
// Configuration de la base de données
$host = '127.0.0.1';
$db   = 'geoguessr_db';
$user = 'root';
$pass = ''; // Mot de passe par défaut pour WAMP
$charset = 'utf8mb4';

// Liste des ports possibles pour WAMP (MySQL/MariaDB)
$possible_ports = [3306, 3307, 3308];
$port = 3306; // Port par défaut, sera mis à jour dynamiquement si nécessaire lors de la connexion

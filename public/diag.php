<?php
/**
 * File: public/diag.php
 * * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Sapienza Università di Roma
 * ============================================================================
 * diag.php — Script di verifica dell'ambiente
 * * Esegue controlli grezzi su:
 * 1. Configurazione del filesystem e percorsi.
 * 2. Caricamento delle variabili d'ambiente (.env).
 * 3. Disponibilità dei driver PDO per PostgreSQL.
 * 4. Integrità della connessione al database.
 */

echo "<pre>\n";
echo "=== Diagnostica di Sistema EventSphere ===\n";
echo "Data/Ora: " . date('Y-m-d H:i:s') . "\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "CWD (Directory Corrente): " . getcwd() . "\n";
echo "__FILE__: " . __FILE__ . "\n";
echo "__DIR__: " . __DIR__ . "\n";

echo "\n--- Step 1: Verifica del file .env ---\n";
$envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
echo "Percorso .env calcolato: $envPath\n";
echo ".env esistente: " . (file_exists($envPath) ? 'SÌ' : 'NO') . "\n";

echo "\n--- Step 2: Caricamento env.php ---\n";
try {
    // Tentativo di caricamento del caricatore di variabili d'ambiente
    require_once __DIR__ . '/../backend/config/env.php';
    echo "env.php caricato correttamente: SÌ\n";
}
catch (Throwable $e) {
    echo "ERRORE in env.php: " . $e->getMessage() . "\n";
}

echo "\n--- Step 3: Stato delle Variabili d'Ambiente ---\n";
echo "DB_HOST: " . (getenv('DB_HOST') ?: 'NON IMPOSTATA') . "\n";
echo "DB_NAME: " . (getenv('DB_NAME') ?: 'NON IMPOSTATA') . "\n";
echo "DB_USER: " . (getenv('DB_USER') ?: 'NON IMPOSTATA') . "\n";

echo "\n--- Step 4: Disponibilità Driver PDO ---\n";
$drivers = PDO::getAvailableDrivers();
echo "Driver disponibili: " . implode(', ', $drivers) . "\n";
echo "Driver 'pdo_pgsql' presente: " . (in_array('pgsql', $drivers) ? 'SÌ' : 'NO') . "\n";

echo "\n--- Step 5: Test di Connessione al Database ---\n";
try {
    require_once __DIR__ . '/../backend/config/Database.php';
    // Test del pattern Singleton per la connessione
    $pdo = Database::getInstance();
    $ver = $pdo->query('SELECT version()')->fetchColumn();
    echo "Connessione DB stabilita: SÌ\n";
    echo "Versione PostgreSQL: " . $ver . "\n";
}
catch (Throwable $e) {
    echo "ERRORE DB: " . $e->getMessage() . "\n";
}

echo "\n==========================================\n";
echo "</pre>\n";
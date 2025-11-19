<?php
// Load environment variables from .env file
require_once __DIR__ . '/../load_env.php';

// Enable error reporting only in development mode
$isDevelopment = getenv('APP_ENV') === 'development' || !getenv('APP_ENV');
if ($isDevelopment) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

class Database {
    // Automatically detect environment for flexible deployment
    private $host;
    private $port;
    private $db_name;
    private $username;
    private $password;
    private $is_postgres = false;
    public $conn;

    public function __construct() {
        // Check for explicit DB_DRIVER override first
        $dbDriver = getenv('DB_DRIVER');
        
        // Force MySQL if DB_DRIVER is set to 'mysql'
        if ($dbDriver === 'mysql') {
            // Use MySQL (explicit override)
            $this->host = getenv('MYSQL_HOST');
            $this->port = getenv('MYSQL_PORT') ?: "3306";
            $this->db_name = getenv('MYSQL_DATABASE');
            $this->username = getenv('MYSQL_USER');
            $this->password = getenv('MYSQL_PASSWORD');
            $this->is_postgres = false;
        }
        // Force PostgreSQL if DB_DRIVER is set to 'pgsql'
        elseif ($dbDriver === 'pgsql') {
            // Use PostgreSQL (explicit override)
            $this->host = getenv('PGHOST');
            $this->port = getenv('PGPORT') ?: "5432";
            $this->db_name = getenv('PGDATABASE');
            $this->username = getenv('PGUSER');
            $this->password = getenv('PGPASSWORD');
            $this->is_postgres = true;
        }
        // Auto-detect: Try PostgreSQL first (Replit environment), then fall back to MySQL
        elseif (getenv('PGHOST')) {
            // Use PostgreSQL (Replit)
            $this->host = getenv('PGHOST');
            $this->port = getenv('PGPORT') ?: "5432";
            $this->db_name = getenv('PGDATABASE');
            $this->username = getenv('PGUSER');
            $this->password = getenv('PGPASSWORD');
            $this->is_postgres = true;
        } else {
            // Use MySQL (cPanel/traditional hosting)
            $this->host = getenv('MYSQL_HOST');
            $this->port = getenv('MYSQL_PORT') ?: "3306";
            $this->db_name = getenv('MYSQL_DATABASE');
            $this->username = getenv('MYSQL_USER');
            $this->password = getenv('MYSQL_PASSWORD');
            $this->is_postgres = false;
        }
        
        // Validate required credentials with detailed error message
        if (!$this->host || !$this->db_name || !$this->username || !$this->password) {
            $missing = [];
            $prefix = $this->is_postgres ? 'PG' : 'MYSQL_';
            if (!$this->host) $missing[] = $prefix . 'HOST';
            if (!$this->db_name) $missing[] = $prefix . 'DATABASE';
            if (!$this->username) $missing[] = $prefix . 'USER';
            if (!$this->password) $missing[] = $prefix . 'PASSWORD';
            
            $envPath = realpath(__DIR__ . '/../../.env');
            $message = 'Missing database credentials: ' . implode(', ', $missing) . '. ';
            $message .= '.env file ' . ($envPath ? 'found at: ' . $envPath : 'NOT FOUND! Please create .env file in project root.');
            
            throw new Exception($message);
        }
    }

    public function getConnection() {
        $this->conn = null;
        try {
            if ($this->is_postgres) {
                // PostgreSQL connection
                $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->db_name}";
                
                $this->conn = new PDO($dsn, $this->username, $this->password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);
                
                // Set UTF-8 encoding for PostgreSQL
                $this->conn->exec("SET NAMES 'UTF8'");
                
                // Check if tables exist (PostgreSQL syntax)
                $stmt = $this->conn->query("SELECT to_regclass('public.users') IS NOT NULL as table_exists");
                $result = $stmt->fetch();
                if (!$result['table_exists']) {
                    $this->setupDatabase();
                }
            } else {
                // MySQL connection
                $dsn = "mysql:host={$this->host};port={$this->port};charset=utf8mb4";
                
                // First check if we can connect to MySQL without specifying a database
                $tempConn = new PDO($dsn, $this->username, $this->password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ]);
                
                // Check if database exists
                $stmt = $tempConn->query("SHOW DATABASES LIKE '{$this->db_name}'");
                if ($stmt->rowCount() === 0) {
                    // Create the database with proper charset
                    $tempConn->exec("CREATE DATABASE IF NOT EXISTS {$this->db_name} 
                        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    error_log("Database {$this->db_name} created successfully");
                }
                
                // Connect to the specific database
                $this->conn = new PDO(
                    $dsn . ";dbname={$this->db_name}",
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                    ]
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Ensure UTF-8 charset is used for the connection
                $this->conn->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->conn->exec("SET CHARACTER SET utf8mb4");
                
                // Check if tables exist, create them if not
                $stmt = $this->conn->query("SHOW TABLES LIKE 'users'");
                if ($stmt->rowCount() === 0) {
                    $this->setupDatabase();
                }
            }
            
            return $this->conn;
        } catch(PDOException $e) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                "error" => "Database connection failed", 
                "details" => $e->getMessage(),
                "code" => $e->getCode()
            ]);
            exit;
        }
    }
    
    private function setupDatabase() {
        // Choose the correct SQL setup file based on database type
        $sqlFile = $this->is_postgres 
            ? __DIR__ . '/../postgres_setup.sql'
            : __DIR__ . '/../cpanel_setup.sql';
        
        if (file_exists($sqlFile)) {
            try {
                $sql = file_get_contents($sqlFile);
                
                // For PostgreSQL, execute the whole file at once
                if ($this->is_postgres) {
                    $this->conn->exec($sql);
                    error_log("PostgreSQL database tables created successfully");
                } else {
                    // For MySQL, split by semicolons
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    
                    foreach ($statements as $statement) {
                        if (!empty($statement) && !preg_match('/^(USE |--)/i', $statement)) {
                            $this->conn->exec($statement);
                        }
                    }
                    error_log("MySQL database tables created successfully");
                }
            } catch (PDOException $e) {
                error_log("Error setting up database: " . $e->getMessage());
                throw $e; // Re-throw for the caller to handle
            }
        } else {
            error_log("SQL setup file not found: {$sqlFile}");
            throw new Exception("Database setup file not found");
        }
    }
}
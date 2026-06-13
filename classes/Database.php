<?php
/**
 * Veritabanı Bağlantı Sınıfı
 * Singleton Pattern kullanarak tek bir bağlantı örneği sağlar
 */

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $config = require __DIR__ . '/../config/database.php';
        
        try {
            $host = $config['host'];
            $port = '';
            if (strpos($host, ':') !== false) {
                list($host, $port) = explode(':', $host);
            }
            $dsn = "mysql:host={$host};" . ($port ? "port={$port};" : "") . "dbname={$config['dbname']};charset={$config['charset']}";
            
            $this->connection = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options']
            );
        } catch (PDOException $e) {
            die("Veritabanı bağlantı hatası: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Query çalıştırma
    public function query($sql, $params = []) {
        try {
            // SQL injection koruması: Parametrelerin sayısını kontrol et
            $placeholderCount = substr_count($sql, '?');
            if (count($params) !== $placeholderCount) {
                error_log("SQL parametre uyumsuzluğu: SQL'de {$placeholderCount} placeholder, " . count($params) . " parametre var.");
                throw new Exception("Veritabanı parametre hatası.");
            }
            
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Veritabanı hatası: " . $e->getMessage() . " | SQL: " . substr($sql, 0, 200));
            throw new Exception("Veritabanı hatası: " . $e->getMessage());
        }
    }
    
    // Tek bir kayıt getir
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }
    
    // Tüm kayıtları getir
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    // Son eklenen ID'yi getir
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    // İşlem başlat
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    // İşlemi onayla
    public function commit() {
        return $this->connection->commit();
    }
    
    // İşlemi geri al
    public function rollback() {
        return $this->connection->rollBack();
    }
    
    // Singleton pattern için clone ve unserialize yasak
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}


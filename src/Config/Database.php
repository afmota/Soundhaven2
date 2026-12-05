<?php
namespace App\Config;

use PDO;
use PDOException;

class Database {
    private static $instance = null;

    public static function getConnection() {
        if (self::$instance === null) {
            $config = @parse_ini_file(__DIR__ . '/../../.env');
            if ($config === false || empty($config['DB_HOST']) || empty($config['DB_NAME']) || empty($config['DB_USER']) || !isset($config['DB_PASS']) || empty($config['DB_CHARSET'])) {
                error_log('Configuração do banco ausente ou inválida em .env');
                http_response_code(500);
                exit('Não foi possível carregar a configuração do sistema.');
            }
            try {
                $dsn = "mysql:host={$config['DB_HOST']};dbname={$config['DB_NAME']};charset={$config['DB_CHARSET']}";
                self::$instance = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $e) {
                error_log('Falha na conexão com o banco: ' . $e->getMessage());
                http_response_code(500);
                exit('Não foi possível conectar ao banco de dados.');
            }
        }
        return self::$instance;
    }
}

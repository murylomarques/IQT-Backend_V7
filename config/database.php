<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for all database work. Of course
    | you may use many connections at once using the Database library.
    |
    */

    'default' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Here are each of the database connections setup for your application.
    | Of course, examples of configuring each database platform that is
    | supported by Laravel is shown below to make development simple.
    |
    |
    | All database work in Laravel is done through the PHP PDO facilities
    | so make sure you have the driver for your particular database of
    | choice installed on your machine before you begin development.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DATABASE_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DATABASE_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

        'melhoria_continua' => [
            'driver' => 'mysql',
            'host' => env('MCP_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('MCP_DB_PORT', env('DB_PORT', '3306')),
            'database' => env('MCP_DB_DATABASE', 'db_Melhoria_continua_operacoes'),
            'username' => env('MCP_DB_USERNAME', env('DB_USERNAME', 'forge')),
            'password' => env('MCP_DB_PASSWORD', env('DB_PASSWORD', '')),
            'unix_socket' => env('MCP_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => false,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'moavi' => [
            'driver' => 'mysql',
            'host' => env('MOAVI_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('MOAVI_DB_PORT', env('DB_PORT', '3306')),
            'database' => env('MOAVI_DB_DATABASE', 'dw_moavi'),
            'username' => env('MOAVI_DB_USERNAME', env('DB_USERNAME', 'forge')),
            'password' => env('MOAVI_DB_PASSWORD', env('DB_PASSWORD', '')),
            'unix_socket' => env('MOAVI_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'tsp' => [
            'driver' => 'mysql',
            'host' => env('TSP_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('TSP_DB_PORT', env('DB_PORT', '3306')),
            'database' => env('TSP_DB_DATABASE', 'dw_tsp'),
            'username' => env('TSP_DB_USERNAME', env('DB_USERNAME', 'forge')),
            'password' => env('TSP_DB_PASSWORD', env('DB_PASSWORD', '')),
            'unix_socket' => env('TSP_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        // Portal FUP: gravação do Compromisso D0 (só man_compromisso). Usuário próprio com GRANT de INSERT/UPDATE nessa tabela;
        // sem FUP_DB_WRITE_* configurado, usa o mesmo da leitura (e a gravação falha se ele for somente leitura).
        'fup_escrita' => [
            'driver' => env('FUP_DB_WRITE_DRIVER', 'mysql'),
            'host' => env('FUP_DB_WRITE_HOST', env('FUP_DB_HOST', env('DB_HOST', '127.0.0.1'))),
            'port' => env('FUP_DB_WRITE_PORT', env('FUP_DB_PORT', env('DB_PORT', '3306'))),
            'database' => env('FUP_DB_WRITE_DATABASE', env('FUP_DB_DATABASE', 'dw_fup')),
            'username' => env('FUP_DB_WRITE_USERNAME', env('FUP_DB_USERNAME', env('DB_USERNAME', 'forge'))),
            'password' => env('FUP_DB_WRITE_PASSWORD', env('FUP_DB_PASSWORD', env('DB_PASSWORD', ''))),
            'unix_socket' => env('FUP_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],

        // Portal FUP (/fup): somente leitura no banco dw_fup
        'fup' => [
            'driver' => 'mysql',
            'host' => env('FUP_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('FUP_DB_PORT', env('DB_PORT', '3306')),
            'database' => env('FUP_DB_DATABASE', 'dw_fup'),
            'username' => env('FUP_DB_USERNAME', env('DB_USERNAME', 'forge')),
            'password' => env('FUP_DB_PASSWORD', env('DB_PASSWORD', '')),
            'unix_socket' => env('FUP_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        // Portal FUP, tela Rota de hoje: somente leitura no dw_operations_planning (mesmo servidor e usuário do dw_fup)
        'fup_ops' => [
            'driver' => 'mysql',
            'host' => env('FUP_OPS_DB_HOST', env('FUP_DB_HOST', env('DB_HOST', '127.0.0.1'))),
            'port' => env('FUP_OPS_DB_PORT', env('FUP_DB_PORT', env('DB_PORT', '3306'))),
            'database' => env('FUP_OPS_DB_DATABASE', 'dw_operations_planning'),
            'username' => env('FUP_OPS_DB_USERNAME', env('FUP_DB_USERNAME', env('DB_USERNAME', 'forge'))),
            'password' => env('FUP_OPS_DB_PASSWORD', env('FUP_DB_PASSWORD', env('DB_PASSWORD', ''))),
            'unix_socket' => env('FUP_DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run in the database.
    |
    */

    'migrations' => 'migrations',

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as APC or Memcached. Laravel makes it easy to dig right in.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],

    ],

];

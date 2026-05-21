<?php

const DB_SERVER = "localhost";
const DB_NAME = "crudsimples";
const DB_USER = "root";
const DB_PASS = "";

try {
    $conexao = new PDO(
        "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS
    );
    $conexao->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    throw new Exception("Erro na conexão:<br>" . $e->getMessage());
}

?>
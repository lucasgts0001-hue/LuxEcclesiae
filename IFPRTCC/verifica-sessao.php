<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


// Se não estiver logado, encerra a sessão antiga (se houver) e volta pro login
if (empty($_SESSION['id'])) {
    // Limpa e destrói qualquer resquício de sessão
    session_unset();
    session_destroy();

    $mensagem = urlencode("Sessão expirada, faça login novamente.");
    header("Location: index.php?mensagem={$mensagem}");
    exit;
}

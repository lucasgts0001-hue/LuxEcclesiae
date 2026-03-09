<?php
require_once 'conexao.php';
session_start();

// Só aceita POST vindo do formulário
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$senhaDigitada = $_POST['senha'] ?? '';

// Validação rápida
if ($email === '' || $senhaDigitada === '') {
    $msg = urlencode('Preencha e-mail e senha.');
    $old = urlencode($email);
    header("Location: index.php?mensagem=$msg&email=$old");
    exit;
}

/**
 * Confere senha considerando:
 * - senhas hashadas com password_hash (caso novo)
 * - senhas antigas em texto puro (caso queira compatibilidade)
 */
function senha_confere(string $senhaDigitada, string $senhaBanco): bool
{
    // Tenta como hash
    if (password_verify($senhaDigitada, $senhaBanco)) {
        return true;
    }

    // OPCIONAL: fallback caso ainda exista senha salva em texto puro
    if ($senhaDigitada === $senhaBanco) {
        return true;
    }

    return false;
}

try {
    $usuario = null;
    $tipo = null; // 'padre' ou 'funcionario'

    // 1) tenta achar como PADRE
    $stmt = $pdo->prepare("
        SELECT 
            idPadre      AS id,
            nomePadre    AS nome,
            emailPadre   AS email,
            senhaPadre   AS senha,
            status
        FROM padre
        WHERE emailPadre = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $usuario = $row;
        $tipo = 'padre';
    } else {
        // 2) não achou como padre -> tenta FUNCIONÁRIO
        $stmt = $pdo->prepare("
            SELECT 
                idFuncionario AS id,
                nomeFunc      AS nome,
                emailFunc     AS email,
                senhaFunc     AS senha,
                status
            FROM funcionario
            WHERE emailFunc = ?
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $usuario = $row;
            $tipo = 'funcionario';
        }
    }

    // Se não achou em tabela nenhuma
    if (!$usuario) {
        $msg = urlencode('E-mail ou senha inválidos.');
        $old = urlencode($email);
        header("Location: index.php?mensagem=$msg&email=$old");
        exit;
    }

    // Verifica se conta está ativa
    if ((int) $usuario['status'] !== 1) {
        $msg = urlencode('Conta inativa. Procure a secretaria paroquial.');
        $old = urlencode($email);
        header("Location: index.php?mensagem=$msg&email=$old");
        exit;
    }

    // Confere senha (hash ou texto puro antigo)
    if (!senha_confere($senhaDigitada, $usuario['senha'])) {
        $msg = urlencode('E-mail ou senha inválidos.');
        $old = urlencode($email);
        header("Location: index.php?mensagem=$msg&email=$old");
        exit;
    }

    // index OK \o/
    $_SESSION['id'] = $usuario['id'];   // idPadre ou idFuncionario
    $_SESSION['nome'] = $usuario['nome']; // usado no topo do sistema
    $_SESSION['tipo'] = $tipo;            // 'padre' ou 'funcionario'

    // Redireciona para a página inicial do sistema
    header('Location: principal.php');
    exit;

} catch (PDOException $e) {
    // Erro genérico para o usuário (não expõe detalhes sensíveis)
    $msg = urlencode('Erro ao autenticar. Tente novamente mais tarde.');
    $old = urlencode($email);
    header("Location: index.php?mensagem=$msg&email=$old");
    exit;
}

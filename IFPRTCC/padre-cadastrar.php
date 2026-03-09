<?php
require_once 'conexao.php';
require_once 'validacao-email.php';


// Exibir erros (durante desenvolvimento)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$mensagem = null;
$erros = [];

// Valores padrão (para manter o que o usuário digitou em caso de erro)
$nomePadre = '';
$dataNascimentoPadre = '';
$CPF = '';
$RG = '';
$telefonePadre = '';
$emailPadre = '';
$dataOrdenacao = '';
$paroquiaAtual = '';
$senhaPadre = '';
$status = 1;

/**
 * Validação básica de CPF (formato e dígitos verificadores)
 */
function validarCPF(?string $cpf): bool
{
    if ($cpf === null) return false;

    // Remove tudo que não for número
    $cpf = preg_replace('/\D+/', '', $cpf);

    // Tem que ter 11 dígitos
    if (strlen($cpf) !== 11) {
        return false;
    }

    // Rejeita sequências tipo 00000000000, 11111111111 etc.
    if (preg_match('/^(.)\1{10}$/', $cpf)) {
        return false;
    }

    // Calcula dígito 1
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += (int)$cpf[$i] * (10 - $i);
    }
    $resto = $soma % 11;
    $digito1 = ($resto < 2) ? 0 : 11 - $resto;
    if ($digito1 !== (int)$cpf[9]) {
        return false;
    }

    // Calcula dígito 2
    $soma = 0;
    for ($i = 0; $i < 10; $i++) {
        $soma += (int)$cpf[$i] * (11 - $i);
    }
    $resto = $soma % 11;
    $digito2 = ($resto < 2) ? 0 : 11 - $resto;
    if ($digito2 !== (int)$cpf[10]) {
        return false;
    }

    return true;
}

// Processar formulário
if (isset($_POST['cadastrarPadre'])) {

    // função helper para limpar campos
    $limpar = function (string $campo): string {
        return isset($_POST[$campo]) ? trim($_POST[$campo]) : '';
    };

    $nomePadre           = $limpar('nomePadre');
    $dataNascimentoPadre = $limpar('dataNascimentoPadre');
    $CPF                 = $limpar('CPF');
    $RG                  = $limpar('RG');
    $telefonePadre       = $limpar('telefonePadre');
    $emailPadre          = $limpar('emailPadre');
    $dataOrdenacao       = $limpar('dataOrdenacao');
    $paroquiaAtual       = $limpar('paroquiaAtual');
    $senhaPadre          = $_POST['senhaPadre'] ?? ''; // não usa trim pra não cortar espaços no meio

    // Normalizações para validação
    $cpfLimpo = preg_replace('/\D+/', '', $CPF);
    $telDigitos = preg_replace('/\D+/', '', $telefonePadre);

    // -------------------
    // VALIDAÇÕES
    // -------------------

    // Nome
    if ($nomePadre === '') {
        $erros['nomePadre'] = 'O nome completo é obrigatório.';
    } elseif (mb_strlen($nomePadre) < 3) {
        $erros['nomePadre'] = 'O nome deve ter pelo menos 3 caracteres.';
    }

    
  // E-mail
if ($emailPadre === '') {
    $erros['emailPadre'] = 'O e-mail é obrigatório.';
} elseif (!filter_var($emailPadre, FILTER_VALIDATE_EMAIL)) {
    $erros['emailPadre'] = 'Informe um e-mail válido.';
} elseif (email_em_uso($pdo, $emailPadre)) {
    $erros['emailPadre'] = 'Este e-mail já está sendo usado em outro cadastro do sistema.';
}


    // Senha
    if ($senhaPadre === '') {
        $erros['senhaPadre'] = 'A senha é obrigatória.';
    } elseif (strlen($senhaPadre) < 6) {
        $erros['senhaPadre'] = 'A senha deve ter pelo menos 6 caracteres.';
    }

    // Data de nascimento
    if ($dataNascimentoPadre === '') {
        $erros['dataNascimentoPadre'] = 'A data de nascimento é obrigatória.';
    } else {
        $dtNasc = DateTime::createFromFormat('Y-m-d', $dataNascimentoPadre);
        if (!$dtNasc || $dtNasc->format('Y-m-d') !== $dataNascimentoPadre) {
            $erros['dataNascimentoPadre'] = 'Informe uma data de nascimento válida.';
        } else {
            $hoje = new DateTime('today');
            if ($dtNasc > $hoje) {
                $erros['dataNascimentoPadre'] = 'A data de nascimento não pode ser no futuro.';
            }
            if ($dtNasc > $hoje->modify('-25 years')) {
                $erros['dataNascimentoPadre'] = 'O sacerdote deve ter pelo menos 25 anos de idade.';
            }
        }
    }

    // Telefone
    if ($telefonePadre === '') {
        $erros['telefonePadre'] = 'O telefone é obrigatório.';
    } elseif (strlen($telDigitos) < 10) {
        // 10 ou 11 dígitos (ex.: 41 3333-4444 ou 41 99999-8888)
        $erros['telefonePadre'] = 'Informe um telefone válido com DDD.';
    }

    // Paróquia atual
    if ($paroquiaAtual === '') {
        $erros['paroquiaAtual'] = 'A paróquia atual é obrigatória.';
    }

    // CPF
    if ($CPF === '') {
        $erros['CPF'] = 'O CPF é obrigatório.';
    } elseif (!validarCPF($CPF)) {
        $erros['CPF'] = 'Informe um CPF válido.';
    } else {
        // Verifica se o CPF já está cadastrado
        try {
            $stmtCheckCPF = $pdo->prepare("SELECT COUNT(*) FROM padre WHERE CPF = ?");
            $stmtCheckCPF->execute([$cpfLimpo]);
            $cpfExiste = $stmtCheckCPF->fetchColumn();

            if ($cpfExiste > 0) {
                $erros['CPF'] = 'Já existe um sacerdote cadastrado com este CPF.';
            }
        } catch (PDOException $e) {
            $mensagem = "Aviso: não foi possível verificar CPF duplicado. Detalhes: " . $e->getMessage();
        }
    }

    // RG
    if ($RG === '') {
        $erros['RG'] = 'O RG é obrigatório.';
    } elseif (strlen(preg_replace('/\s+/', '', $RG)) < 4) {
        $erros['RG'] = 'Informe um RG válido.';
    }

   // Data de ordenação (AGORA OPCIONAL)
// Só valida se o campo foi preenchido
if ($dataOrdenacao !== '') {
    $dtOrd = DateTime::createFromFormat('Y-m-d', $dataOrdenacao);
    if (!$dtOrd || $dtOrd->format('Y-m-d') !== $dataOrdenacao) {
        $erros['dataOrdenacao'] = 'Informe uma data de ordenação válida.';
    } else {
        $hoje = new DateTime('today');
        if ($dtOrd > $hoje) {
            $erros['dataOrdenacao'] = 'A data de ordenação não pode ser no futuro.';
        }
        // Se tiver data de nascimento válida, garantimos que a ordenação seja depois
        if (!empty($dtNasc) && $dtOrd < $dtNasc) {
            $erros['dataOrdenacao'] = 'A ordenação não pode ser anterior à data de nascimento.';
        }
    }
}


    // Se não houver erros -> grava no banco
    if (empty($erros)) {
        try {
            // Hash da senha antes de salvar
            $senhaHash = password_hash($senhaPadre, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO padre 
                (nomePadre, dataNascimentoPadre, CPF, RG, telefonePadre, emailPadre, dataOrdenacao, paroquiaAtual, senhaPadre, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $ok = $stmt->execute([
                $nomePadre,
                $dataNascimentoPadre,
                $cpfLimpo, // CPF apenas com dígitos
                $RG,
                $telefonePadre,
                $emailPadre,
                $dataOrdenacao,
                $paroquiaAtual,
                $senhaHash,
                $status
            ]);

            if ($ok) {
                $mensagem = "Sacerdote cadastrado com sucesso!";

                // Limpa campos
                $nomePadre = $dataNascimentoPadre = $CPF = $RG = $telefonePadre = $emailPadre = $dataOrdenacao = $paroquiaAtual = $senhaPadre = '';
            } else {
                $mensagem = "Ocorreu um erro ao cadastrar o sacerdote.";
            }
        } catch (PDOException $e) {
            $mensagem = "Erro no banco de dados: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Sacerdotes - Lux Ecclesiae</title>

    <!-- Bootstrap e Ícones -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Estilo Lux Ecclesiae -->
    <style>
        body {
            background-color: #fdfaf5;
            color: #1f1b18;
            font-family: 'Poppins', sans-serif;
        }
        h3 {
            font-family: 'Playfair Display', serif;
            color: #a7852f;
        }
        .card {
            border-top: 3px solid #c6a34f;
            border-radius: 10px;
        }
        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f;
        }
        .btn-outline-warning:hover {
            background-color: #c6a34f;
            color: #fff;
        }
        .btn-secondary {
            background-color: #5c5955;
            border: none;
        }
        .btn-secondary:hover {
            background-color: #1f1b18;
        }
        .form-label {
            font-weight: 500;
        }
        .is-invalid {
            border-color: #dc3545 !important;
        }
        .invalid-feedback {
            display: block;
        }
    </style>
</head>

<body>
    <?php require_once 'menu.php'; ?>

    <div class="container py-5">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-person-badge-fill me-3" style="font-size:1.8rem; color:#c6a34f;"></i>
                <h3 class="m-0">Cadastro de Sacerdotes</h3>
            </div>
        </div>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-info text-center"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

        <?php if (!empty($erros)): ?>
            <div class="alert alert-danger">
                <strong>Por favor, corrija os erros abaixo:</strong>
                <ul class="mb-0">
                    <?php foreach ($erros as $erro): ?>
                        <li><?= htmlspecialchars($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="card p-4 shadow-sm border-0">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="nomePadre" class="form-label">Nome Completo*</label>
                    <input
                        type="text"
                        name="nomePadre"
                        id="nomePadre"
                        class="form-control <?= isset($erros['nomePadre']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($nomePadre) ?>"
                        required
                    >
                    <?php if (isset($erros['nomePadre'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['nomePadre']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="emailPadre" class="form-label">Email*</label>
                    <input
                        type="email"
                        name="emailPadre"
                        id="emailPadre"
                        class="form-control <?= isset($erros['emailPadre']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($emailPadre) ?>"
                        required
                    >
                    <?php if (isset($erros['emailPadre'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['emailPadre']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mt-3">
                    <label for="senhaPadre" class="form-label">Senha*</label>
                    <input
                        type="password"
                        name="senhaPadre"
                        id="senhaPadre"
                        class="form-control <?= isset($erros['senhaPadre']) ? 'is-invalid' : '' ?>"
                        required
                    >
                    <?php if (isset($erros['senhaPadre'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['senhaPadre']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="dataNascimentoPadre" class="form-label">Data de Nascimento*</label>
                    <input
                        type="date"
                        name="dataNascimentoPadre"
                        id="dataNascimentoPadre"
                        class="form-control <?= isset($erros['dataNascimentoPadre']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($dataNascimentoPadre) ?>"
                        max="<?= date('Y-m-d'); ?>"
                        required
                    >
                    <?php if (isset($erros['dataNascimentoPadre'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['dataNascimentoPadre']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="telefonePadre" class="form-label">Telefone*</label>
                    <input
                        type="text"
                        name="telefonePadre"
                        id="telefonePadre"
                        class="form-control <?= isset($erros['telefonePadre']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($telefonePadre) ?>"
                        placeholder="(41) 99999-9999"
                        required
                    >
                    <?php if (isset($erros['telefonePadre'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['telefonePadre']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="paroquiaAtual" class="form-label">Paróquia Atual*</label>
                    <input
                        type="text"
                        name="paroquiaAtual"
                        id="paroquiaAtual"
                        class="form-control <?= isset($erros['paroquiaAtual']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($paroquiaAtual) ?>"
                        required
                    >
                    <?php if (isset($erros['paroquiaAtual'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['paroquiaAtual']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="my-4" style="border-top:2px solid #c6a34f;">

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="CPF" class="form-label">CPF*</label>
                    <input
                        type="text"
                        name="CPF"
                        id="CPF"
                        class="form-control <?= isset($erros['CPF']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($CPF) ?>"
                        placeholder="000.000.000-00"
                        required
                    >
                    <?php if (isset($erros['CPF'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['CPF']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="RG" class="form-label">RG*</label>
                    <input
                        type="text"
                        name="RG"
                        id="RG"
                        class="form-control <?= isset($erros['RG']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($RG) ?>"
                        required
                    >
                    <?php if (isset($erros['RG'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['RG']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="dataOrdenacao" class="form-label">Data de Ordenação</label>
                    <input
                        type="date"
                        name="dataOrdenacao"
                        id="dataOrdenacao"
                        class="form-control <?= isset($erros['dataOrdenacao']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($dataOrdenacao) ?>"
                        max="<?= date('Y-m-d'); ?>"
                    >
                    <?php if (isset($erros['dataOrdenacao'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['dataOrdenacao']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" name="cadastrarPadre" class="btn btn-outline-warning me-2">
                    <i class="bi bi-person-check"></i> Cadastrar
                </button>
                <a href="padre-listar.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

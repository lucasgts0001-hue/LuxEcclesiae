<?php
require_once 'conexao.php';
require_once 'validacao-email.php';

// Habilitar erros (para debug durante o desenvolvimento)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$mensagem = null;
$erros = [];

// valores padrão (para reaproveitar em caso de erro)
$nomeFunc = $emailFunc = $dataNascimentoFunc = $sexoFunc = $estadoCivilFunc = '';
$telefoneFunc = $CPFfunc = $RGfunc = $bairroFunc = $cidadeFunc = $ruaFunc = '';
$numeroFunc = $complemento = $CEPfunc = '';
$senhaFunc = '';
$status = 1;

/**
 * Validação básica de CPF (mesma lógica que usamos nos sacerdotes)
 */
function validarCPF(?string $cpf): bool
{
    if ($cpf === null) return false;

    // Remove tudo que não for número
    $cpf = preg_replace('/\D+/', '', $cpf);

    if (strlen($cpf) !== 11) {
        return false;
    }

    // Rejeita sequências tipo 00000000000, 11111111111 etc.
    if (preg_match('/^(.)\1{10}$/', $cpf)) {
        return false;
    }

    // Dígito 1
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += (int)$cpf[$i] * (10 - $i);
    }
    $resto = $soma % 11;
    $digito1 = ($resto < 2) ? 0 : 11 - $resto;
    if ($digito1 !== (int)$cpf[9]) {
        return false;
    }

    // Dígito 2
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

// Processamento do formulário
if (isset($_POST['cadastrarFunc'])) {

    // helper pra limpar campos (trim)
    $limpar = function (string $campo): string {
        return isset($_POST[$campo]) ? trim($_POST[$campo]) : '';
    };

    $nomeFunc            = $limpar('nomeFunc');
    $emailFunc           = $limpar('emailFunc');
    $dataNascimentoFunc  = $limpar('dataNascimentoFunc');
    $sexoFunc            = $limpar('sexoFunc');
    $estadoCivilFunc     = $limpar('estadoCivilFunc');
    $telefoneFunc        = $limpar('telefoneFunc');
    $CPFfunc             = $limpar('CPFfunc');
    $RGfunc              = $limpar('RGfunc');
    $bairroFunc          = $limpar('bairroFunc');
    $cidadeFunc          = $limpar('cidadeFunc');
    $ruaFunc             = $limpar('ruaFunc');
    $numeroFunc          = $limpar('numeroFunc');
    $complemento         = $limpar('complemento');
    $CEPfunc             = $limpar('CEPfunc');
    $senhaFunc           = $_POST['senhaFunc'] ?? ''; // não dá trim na senha
    $status              = 1;

    // normalizações auxiliares
    $telDigitos = preg_replace('/\D+/', '', $telefoneFunc);
    $cpfLimpo   = preg_replace('/\D+/', '', $CPFfunc);

    // -------------------------
    // VALIDAÇÕES
    // -------------------------

    // Nome
    if ($nomeFunc === '') {
        $erros['nomeFunc'] = 'O nome completo é obrigatório.';
    } elseif (mb_strlen($nomeFunc) < 3) {
        $erros['nomeFunc'] = 'O nome deve ter pelo menos 3 caracteres.';
    }

    // Email – obrigatório, formato e ÚNICO no sistema
    if ($emailFunc === '') {
        $erros['emailFunc'] = 'O e-mail é obrigatório.';
    } elseif (!filter_var($emailFunc, FILTER_VALIDATE_EMAIL)) {
        $erros['emailFunc'] = 'Informe um e-mail válido.';
    } elseif (email_em_uso($pdo, $emailFunc)) {
        // mesma mensagem dos outros cadastros
        $erros['emailFunc'] = 'Já existe um cadastro utilizando este e-mail no sistema.';
    }

    // Senha
    if ($senhaFunc === '') {
        $erros['senhaFunc'] = 'A senha é obrigatória.';
    } elseif (strlen($senhaFunc) < 6) {
        $erros['senhaFunc'] = 'A senha deve ter pelo menos 6 caracteres.';
    }

    // Data de nascimento
    if ($dataNascimentoFunc === '') {
        $erros['dataNascimentoFunc'] = 'A data de nascimento é obrigatória.';
    } else {
        $dtNasc = DateTime::createFromFormat('Y-m-d', $dataNascimentoFunc);
        if (!$dtNasc || $dtNasc->format('Y-m-d') !== $dataNascimentoFunc) {
            $erros['dataNascimentoFunc'] = 'Informe uma data de nascimento válida.';
        } else {
            $hoje = new DateTime('today');
            if ($dtNasc > $hoje) {
                $erros['dataNascimentoFunc'] = 'A data de nascimento não pode ser no futuro.';
            }
            if ($dtNasc > $hoje->modify('-18 years')) {
                $erros[] = 'O funcionário deve ter pelo menos 18 anos de idade.';
            }
        }
    }

    // Sexo (deve ser um valor permitido)
    $sexosValidos = ['Masculino', 'Feminino', 'Outro'];
    if ($sexoFunc === '' || !in_array($sexoFunc, $sexosValidos, true)) {
        $erros['sexoFunc'] = 'Selecione uma opção de sexo.';
    }

    // Estado civil (deve ser um valor permitido)
    $estadosValidos = ['Solteiro(a)', 'Casado(a)', 'Divorciado(a)', 'Viúvo(a)'];
    if ($estadoCivilFunc === '' || !in_array($estadoCivilFunc, $estadosValidos, true)) {
        $erros['estadoCivilFunc'] = 'Selecione um estado civil válido.';
    }

    // Telefone
    if ($telefoneFunc === '') {
        $erros['telefoneFunc'] = 'O telefone é obrigatório.';
    } elseif (strlen($telDigitos) < 10) {
        $erros['telefoneFunc'] = 'Informe um telefone válido com DDD.';
    }

    // CPF
    if ($CPFfunc === '') {
        $erros['CPFfunc'] = 'O CPF é obrigatório.';
    } elseif (!validarCPF($CPFfunc)) {
        $erros['CPFfunc'] = 'Informe um CPF válido.';
    } else {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM funcionario WHERE CPFfunc = ?");
            $st->execute([$cpfLimpo]); // usa CPF só com dígitos
            if ($st->fetchColumn() > 0) {
                $erros['CPFfunc'] = 'Já existe um funcionário com este CPF.';
            }
        } catch (PDOException $e) {
            $mensagem = "Aviso: não foi possível verificar CPF duplicado. Detalhes: " . $e->getMessage();
        }
    }

    // RG
    if ($RGfunc === '') {
        $erros['RGfunc'] = 'O RG é obrigatório.';
    } elseif (strlen(preg_replace('/\s+/', '', $RGfunc)) < 4) {
        $erros['RGfunc'] = 'Informe um RG válido.';
    }

    // Endereço
    if ($CEPfunc === '') {
        $erros['CEPfunc'] = 'O CEP é obrigatório.';
    }
    if ($bairroFunc === '') {
        $erros['bairroFunc'] = 'O bairro é obrigatório.';
    }
    if ($cidadeFunc === '') {
        $erros['cidadeFunc'] = 'A cidade é obrigatória.';
    }
    if ($ruaFunc === '') {
        $erros['ruaFunc'] = 'A rua é obrigatória.';
    }
    if ($numeroFunc === '') {
        $erros['numeroFunc'] = 'O número é obrigatório.';
    }

    // Se não houver erros -> grava no banco
    if (empty($erros)) {
        try {
            // hash da senha
            $senhaHash = password_hash($senhaFunc, PASSWORD_DEFAULT);

            // Usando prepared statement com PDO
            $stmt = $pdo->prepare("
                INSERT INTO funcionario (
                    nomeFunc, emailFunc, dataNascimentoFunc, sexoFunc, estadoCivilFunc,
                    telefoneFunc, CPFfunc, RGfunc, bairroFunc, cidadeFunc, ruaFunc, 
                    numeroFunc, complemento, CEPfunc, senhaFunc, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $ok = $stmt->execute([
                $nomeFunc,
                $emailFunc,
                $dataNascimentoFunc,
                $sexoFunc,
                $estadoCivilFunc,
                $telefoneFunc,
                $cpfLimpo,      // grava CPF só com dígitos
                $RGfunc,
                $bairroFunc,
                $cidadeFunc,
                $ruaFunc,
                $numeroFunc,
                $complemento,
                $CEPfunc,
                $senhaHash,    // grava hash, não a senha crua
                $status
            ]);

            if ($ok) {
                $mensagem = "✅ Funcionário cadastrado com sucesso!";
                // limpa campos
                $nomeFunc = $emailFunc = $dataNascimentoFunc = $sexoFunc = $estadoCivilFunc = '';
                $telefoneFunc = $CPFfunc = $RGfunc = $bairroFunc = $cidadeFunc = $ruaFunc = '';
                $numeroFunc = $complemento = $CEPfunc = $senhaFunc = '';
            } else {
                $mensagem = "❌ Erro ao cadastrar funcionário.";
            }
        } catch (PDOException $e) {
            $mensagem = "❌ Erro no banco de dados: " . $e->getMessage();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Funcionários - Lux Ecclesiae</title>

    <!-- Bootstrap & Ícones -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Estilo Lux Ecclesiae -->
    <style>
        body {
            background-color: #fdfaf5;
            color: #1f1b18;
            font-family: 'Poppins', sans-serif;
        }
        h3, h5 {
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
                <i class="bi bi-person-plus-fill me-3" style="font-size: 1.8rem; color:#c6a34f;"></i>
                <h3 class="m-0">Cadastro de Funcionários</h3>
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
                    <label for="nomeFunc" class="form-label">Nome Completo*</label>
                    <input
                        name="nomeFunc"
                        type="text"
                        class="form-control <?= isset($erros['nomeFunc']) ? 'is-invalid' : '' ?>"
                        id="nomeFunc"
                        value="<?= htmlspecialchars($nomeFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['nomeFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['nomeFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="emailFunc" class="form-label">Email*</label>
                    <input
                        name="emailFunc"
                        type="email"
                        class="form-control <?= isset($erros['emailFunc']) ? 'is-invalid' : '' ?>"
                        id="emailFunc"
                        value="<?= htmlspecialchars($emailFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['emailFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['emailFunc']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="col-md-6 mt-3">
                    <label for="senhaFunc" class="form-label">Senha*</label>
                    <input
                        name="senhaFunc"
                        type="password"
                        class="form-control <?= isset($erros['senhaFunc']) ? 'is-invalid' : '' ?>"
                        id="senhaFunc"
                        required
                    >
                    <?php if (isset($erros['senhaFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['senhaFunc']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="dataNascimentoFunc" class="form-label">Data de Nascimento*</label>
                    <input
                        name="dataNascimentoFunc"
                        type="date"
                        class="form-control <?= isset($erros['dataNascimentoFunc']) ? 'is-invalid' : '' ?>"
                        id="dataNascimentoFunc"
                        value="<?= htmlspecialchars($dataNascimentoFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['dataNascimentoFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['dataNascimentoFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="sexoFunc" class="form-label">Sexo*</label>
                    <select
                        name="sexoFunc"
                        id="sexoFunc"
                        class="form-select <?= isset($erros['sexoFunc']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="" disabled <?= $sexoFunc === '' ? 'selected' : '' ?>>Selecione...</option>
                        <option value="Masculino" <?= $sexoFunc === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                        <option value="Feminino" <?= $sexoFunc === 'Feminino' ? 'selected' : '' ?>>Feminino</option>
                        <option value="Outro" <?= $sexoFunc === 'Outro' ? 'selected' : '' ?>>Outro</option>
                    </select>
                    <?php if (isset($erros['sexoFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['sexoFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="estadoCivilFunc" class="form-label">Estado Civil*</label>
                    <select
                        name="estadoCivilFunc"
                        id="estadoCivilFunc"
                        class="form-select <?= isset($erros['estadoCivilFunc']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="" disabled <?= $estadoCivilFunc === '' ? 'selected' : '' ?>>Selecione...</option>
                        <option value="Solteiro(a)" <?= $estadoCivilFunc === 'Solteiro(a)' ? 'selected' : '' ?>>Solteiro(a)</option>
                        <option value="Casado(a)" <?= $estadoCivilFunc === 'Casado(a)' ? 'selected' : '' ?>>Casado(a)</option>
                        <option value="Divorciado(a)" <?= $estadoCivilFunc === 'Divorciado(a)' ? 'selected' : '' ?>>Divorciado(a)</option>
                        <option value="Viúvo(a)" <?= $estadoCivilFunc === 'Viúvo(a)' ? 'selected' : '' ?>>Viúvo(a)</option>
                    </select>
                    <?php if (isset($erros['estadoCivilFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['estadoCivilFunc']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="telefoneFunc" class="form-label">Telefone*</label>
                    <input
                        name="telefoneFunc"
                        type="text"
                        class="form-control <?= isset($erros['telefoneFunc']) ? 'is-invalid' : '' ?>"
                        id="telefoneFunc"
                        value="<?= htmlspecialchars($telefoneFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['telefoneFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['telefoneFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="CPFfunc" class="form-label">CPF*</label>
                    <input
                        name="CPFfunc"
                        type="text"
                        class="form-control <?= isset($erros['CPFfunc']) ? 'is-invalid' : '' ?>"
                        id="CPFfunc"
                        value="<?= htmlspecialchars($CPFfunc) ?>"
                        required
                    >
                    <?php if (isset($erros['CPFfunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['CPFfunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="RGfunc" class="form-label">RG*</label>
                    <input
                        name="RGfunc"
                        type="text"
                        class="form-control <?= isset($erros['RGfunc']) ? 'is-invalid' : '' ?>"
                        id="RGfunc"
                        value="<?= htmlspecialchars($RGfunc) ?>"
                        required
                    >
                    <?php if (isset($erros['RGfunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['RGfunc']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="my-4" style="border-top:2px solid #c6a34f;">

            <h5 class="mb-4">
                <i class="bi bi-geo-alt-fill me-2" style="color:#c6a34f;"></i>Endereço Completo
            </h5>

            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="CEPfunc" class="form-label">CEP*</label>
                    <input
                        type="text"
                        name="CEPfunc"
                        class="form-control <?= isset($erros['CEPfunc']) ? 'is-invalid' : '' ?>"
                        id="CEPfunc"
                        value="<?= htmlspecialchars($CEPfunc) ?>"
                        required
                    >
                    <?php if (isset($erros['CEPfunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['CEPfunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="bairroFunc" class="form-label">Bairro*</label>
                    <input
                        type="text"
                        name="bairroFunc"
                        class="form-control <?= isset($erros['bairroFunc']) ? 'is-invalid' : '' ?>"
                        id="bairroFunc"
                        value="<?= htmlspecialchars($bairroFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['bairroFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['bairroFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label for="cidadeFunc" class="form-label">Cidade*</label>
                    <input
                        type="text"
                        name="cidadeFunc"
                        class="form-control <?= isset($erros['cidadeFunc']) ? 'is-invalid' : '' ?>"
                        id="cidadeFunc"
                        value="<?= htmlspecialchars($cidadeFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['cidadeFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['cidadeFunc']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-5">
                    <label for="ruaFunc" class="form-label">Rua*</label>
                    <input
                        type="text"
                        name="ruaFunc"
                        class="form-control <?= isset($erros['ruaFunc']) ? 'is-invalid' : '' ?>"
                        id="ruaFunc"
                        value="<?= htmlspecialchars($ruaFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['ruaFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['ruaFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <label for="numeroFunc" class="form-label">Número*</label>
                    <input
                        type="text"
                        name="numeroFunc"
                        class="form-control <?= isset($erros['numeroFunc']) ? 'is-invalid' : '' ?>"
                        id="numeroFunc"
                        value="<?= htmlspecialchars($numeroFunc) ?>"
                        required
                    >
                    <?php if (isset($erros['numeroFunc'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['numeroFunc']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-5">
                    <label for="complemento" class="form-label">Complemento</label>
                    <input
                        type="text"
                        name="complemento"
                        class="form-control"
                        id="complemento"
                        value="<?= htmlspecialchars($complemento) ?>"
                    >
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button name="cadastrarFunc" type="submit" class="btn btn-outline-warning me-2">
                    <i class="bi bi-person-check"></i> Cadastrar
                </button>
                <a href="funcionario-listar.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

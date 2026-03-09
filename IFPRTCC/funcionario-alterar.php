<?php
require_once 'conexao.php';
require_once 'validacao-email.php';

// Exibir erros em ambiente local
ini_set('display_errors', 1);
error_reporting(E_ALL);

$mensagem = null;
$erros = [];

/**
 * Validação básica de CPF (mesma lógica dos outros arquivos)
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

// Pega e valida ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: funcionario-listar.php');
    exit;
}

// Buscar funcionário existente
$stmt = $pdo->prepare("SELECT * FROM funcionario WHERE idFuncionario = ?");
$stmt->execute([$id]);
$funcionario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$funcionario) {
    die("Funcionário não encontrado.");
}

$sexoFunc        = $funcionario['sexoFunc']        ?? '';
$estadoCivilFunc = $funcionario['estadoCivilFunc'] ?? '';


// Atualizar funcionário
if (isset($_POST["salvar"])) {

    // Lê campos do form (com trim nos textos)
    $nomeFunc           = trim($_POST['nomeFunc']           ?? '');
    $emailFunc          = trim($_POST['emailFunc']          ?? '');
    $dataNascimentoFunc = trim($_POST['dataNascimentoFunc'] ?? '');
    $sexoFunc           = trim($_POST['sexoFunc']           ?? '');
    $estadoCivilFunc    = trim($_POST['estadoCivilFunc']    ?? '');
    $telefoneFunc       = trim($_POST['telefoneFunc']       ?? '');
    $CPFfunc            = trim($_POST['CPFfunc']            ?? '');
    $RGfunc             = trim($_POST['RGfunc']             ?? '');
    $bairroFunc         = trim($_POST['bairroFunc']         ?? '');
    $cidadeFunc         = trim($_POST['cidadeFunc']         ?? '');
    $ruaFunc            = trim($_POST['ruaFunc']            ?? '');
    $numeroFunc         = trim($_POST['numeroFunc']         ?? '');
    $complemento        = trim($_POST['complemento']        ?? '');
    $CEPfunc            = trim($_POST['CEPfunc']            ?? '');
    $status             = $_POST['status']                  ?? 1;
    $novaSenha          = $_POST['senhaFunc']               ?? '';

    // Normalizações auxiliares
    $telDigitos = preg_replace('/\D+/', '', $telefoneFunc);
    $cpfLimpo   = preg_replace('/\D+/', '', $CPFfunc);

    // ---------- VALIDAÇÕES ----------

    // Nome
    if ($nomeFunc === '') {
        $erros[] = 'O nome completo é obrigatório.';
    } elseif (mb_strlen($nomeFunc) < 3) {
        $erros[] = 'O nome deve ter pelo menos 3 caracteres.';
    }

    // E-mail – obrigatório, formato, único no sistema
    if ($emailFunc === '') {
        $erros[] = 'O e-mail é obrigatório.';
    } elseif (!filter_var($emailFunc, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    } elseif (email_em_uso($pdo, $emailFunc, 'funcionario', (int)$id)) {
        $erros[] = 'Já existe outro cadastro utilizando este e-mail no sistema.';
    }

    // Data de nascimento
    $dtNasc = null;
    if ($dataNascimentoFunc === '') {
        $erros[] = 'A data de nascimento é obrigatória.';
    } else {
        $dtNasc = DateTime::createFromFormat('Y-m-d', $dataNascimentoFunc);
        if (!$dtNasc || $dtNasc->format('Y-m-d') !== $dataNascimentoFunc) {
            $erros[] = 'Informe uma data de nascimento válida.';
        } else {
            $hoje = new DateTime('today');
            if ($dtNasc > $hoje) {
                $erros[] = 'A data de nascimento não pode ser no futuro.';
            }
        }
    }

    $sexosValidos = ['Masculino', 'Feminino', 'Outro'];
    if ($sexoFunc === '' || !in_array($sexoFunc, $sexosValidos, true)) {
        $erros['sexoFunc'] = 'Selecione uma opção de sexo válida.';
    }

    // Estado civil
    $estadosValidos = ['Solteiro(a)', 'Casado(a)', 'Divorciado(a)', 'Viúvo(a)'];
    if ($estadoCivilFunc === '' || !in_array($estadoCivilFunc, $estadosValidos, true)) {
        $erros['estadoCivilFunc'] = 'Selecione um estado civil válido.';
    }

    // Telefone
    if ($telefoneFunc === '') {
        $erros[] = 'O telefone é obrigatório.';
    } elseif (strlen($telDigitos) < 10) {
        $erros[] = 'Informe um telefone válido com DDD.';
    }

    // CPF
    if ($CPFfunc === '') {
        $erros[] = 'O CPF é obrigatório.';
    } elseif (!validarCPF($CPFfunc)) {
        $erros[] = 'Informe um CPF válido.';
    } else {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM funcionario WHERE CPFfunc = ? AND idFuncionario <> ?");
            $st->execute([$cpfLimpo, $id]);
            if ($st->fetchColumn() > 0) {
                $erros[] = 'Já existe um funcionário com este CPF.';
            }
        } catch (PDOException $e) {
            $mensagem = "Aviso: não foi possível verificar CPF duplicado. Detalhes: " . $e->getMessage();
        }
    }

    // RG
    if ($RGfunc === '') {
        $erros[] = 'O RG é obrigatório.';
    } elseif (strlen(preg_replace('/\s+/', '', $RGfunc)) < 4) {
        $erros[] = 'Informe um RG válido.';
    }

    // Endereço
    if ($CEPfunc === '') {
        $erros[] = 'O CEP é obrigatório.';
    }
    if ($bairroFunc === '') {
        $erros[] = 'O bairro é obrigatório.';
    }
    if ($cidadeFunc === '') {
        $erros[] = 'A cidade é obrigatória.';
    }
    if ($ruaFunc === '') {
        $erros[] = 'A rua é obrigatória.';
    }
    if ($numeroFunc === '') {
        $erros[] = 'O número é obrigatório.';
    }

    // Nova senha (opcional, mas se preencher tem regra)
    if ($novaSenha !== '' && strlen($novaSenha) < 6) {
        $erros[] = 'A nova senha deve ter pelo menos 6 caracteres.';
    }

    // Se tiver erro, monta mensagem e NÃO atualiza
    if (!empty($erros)) {
        $mensagem = 'Por favor, corrija os seguintes erros: ' . implode(' ', $erros);
    } else {
        // Decide a senha que será salva
        if ($novaSenha !== '') {
            // Usuário digitou nova senha → gera novo hash
            $senhaParaSalvar = password_hash($novaSenha, PASSWORD_DEFAULT);
        } else {
            // Mantém a senha atual (hash já salvo no banco)
            $senhaParaSalvar = $funcionario['senhaFunc'];
        }

        $sql = "UPDATE funcionario SET 
            nomeFunc = ?, 
            emailFunc = ?, 
            dataNascimentoFunc = ?, 
            sexoFunc = ?, 
            estadoCivilFunc = ?, 
            telefoneFunc = ?, 
            CPFfunc = ?, 
            RGfunc = ?, 
            bairroFunc = ?, 
            cidadeFunc = ?, 
            ruaFunc = ?, 
            numeroFunc = ?, 
            complemento = ?, 
            CEPfunc = ?,
            senhaFunc = ?, 
            status = ?
            WHERE idFuncionario = ?";
            
        $stmt = $pdo->prepare($sql);
        $sucesso = $stmt->execute([
            $nomeFunc,
            $emailFunc,
            $dataNascimentoFunc,
            $sexoFunc,
            $estadoCivilFunc,
            $telefoneFunc,
            $cpfLimpo,      // CPF só com dígitos
            $RGfunc,
            $bairroFunc,
            $cidadeFunc,
            $ruaFunc,
            $numeroFunc,
            $complemento,
            $CEPfunc,
            $senhaParaSalvar, // hash novo ou antigo
            $status,
            $id
        ]);

        if ($sucesso) {
            header('Location: funcionario-listar.php?editado=1');
            exit;
        } else {
            $mensagem = "Erro ao atualizar o registro.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alterar Funcionário - Lux Ecclesiae</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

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
        .form-control:focus {
            border-color: #c6a34f;
            box-shadow: 0 0 0 0.15rem rgba(198,163,79,.25);
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</head>

<body>
    <?php require_once 'menu.php'; ?>

    <div class="container py-5">

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-pencil-square me-3" style="font-size: 1.8rem; color:#c6a34f;"></i>
                <h3 class="m-0">Alterar Funcionário</h3>
            </div>
        </div>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

        <form method="post" class="card p-4 shadow-sm border-0">

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="nomeFunc" class="form-label">Nome Completo</label>
                    <input type="text" name="nomeFunc" id="nomeFunc" class="form-control" required
                           value="<?= htmlspecialchars($funcionario['nomeFunc']) ?>">
                </div>

                <div class="col-md-3">
                    <label for="CPFfunc" class="form-label">CPF</label>
                    <input type="text" name="CPFfunc" id="CPFfunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['CPFfunc']) ?>">
                </div>

                <div class="col-md-3">
                    <label for="RGfunc" class="form-label">RG</label>
                    <input type="text" name="RGfunc" id="RGfunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['RGfunc']) ?>">
                </div>

                <div class="col-md-6">
                    <label for="emailFunc" class="form-label">Email</label>
                    <input type="email" name="emailFunc" id="emailFunc" class="form-control" required
                           value="<?= htmlspecialchars($funcionario['emailFunc']) ?>">
                </div>
                
                <div class="col-md-6 mt-3">
                    <label for="senhaFunc" class="form-label">Nova Senha (opcional)</label>
                    <input type="password" name="senhaFunc" id="senhaFunc" class="form-control"
                           placeholder="Preencha para alterar a senha">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="dataNascimentoFunc" class="form-label">Data de Nascimento</label>
                    <input type="date" name="dataNascimentoFunc" id="dataNascimentoFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['dataNascimentoFunc']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="sexoFunc" class="form-label">Sexo</label>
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
                    <label for="estadoCivilFunc" class="form-label">Estado Civil</label>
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
                
                <div class="col-md-3">
                    <label for="telefoneFunc" class="form-label">Telefone</label>
                    <input type="text" name="telefoneFunc" id="telefoneFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['telefoneFunc']) ?>">
                </div>
            </div>

            <hr class="my-4" style="border-top:2px solid #c6a34f;">

            <h5 style="color:#a7852f; font-family:'Playfair Display', serif;">Endereço</h5>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="CEPfunc" class="form-label">CEP</label>
                    <input type="text" name="CEPfunc" id="CEPfunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['CEPfunc']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="bairroFunc" class="form-label">Bairro</label>
                    <input type="text" name="bairroFunc" id="bairroFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['bairroFunc']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="cidadeFunc" class="form-label">Cidade</label>
                    <input type="text" name="cidadeFunc" id="cidadeFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['cidadeFunc']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="ruaFunc" class="form-label">Rua</label>
                    <input type="text" name="ruaFunc" id="ruaFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['ruaFunc']) ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-2">
                    <label for="numeroFunc" class="form-label">Número</label>
                    <input type="text" name="numeroFunc" id="numeroFunc" class="form-control"
                           value="<?= htmlspecialchars($funcionario['numeroFunc']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="complemento" class="form-label">Complemento</label>
                    <input type="text" name="complemento" id="complemento" class="form-control"
                           value="<?= htmlspecialchars($funcionario['complemento']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label><br>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="sim" value="1"
                        <?= $funcionario['status'] == 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="sim">Ativo</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" id="nao" value="0"
                        <?= $funcionario['status'] == 0 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="nao">Inativo</label>
                </div>
            </div>

            <div class="text-end mt-4">
                <button type="submit" name="salvar" class="btn btn-outline-warning me-2">
                    <i class="bi bi-save"></i> Salvar Alterações
                </button>
                <a href="funcionario-listar.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </form>
    </div>
</body>
</html>

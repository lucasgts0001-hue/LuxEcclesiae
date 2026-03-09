<?php
require_once 'conexao.php';
require_once 'validacao-email.php';

// Exibir erros em ambiente local (opcional)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// --- Função de validação de CPF (mesma lógica usada no cadastro) ---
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

// 1. Verifica ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: padre-listar.php');
    exit;
}

// 2. Busca dados do padre
$stmt = $pdo->prepare("SELECT * FROM padre WHERE idPadre = ?");
$stmt->execute([$id]);
$padre = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$padre) {
    die("Sacerdote não encontrado.");
}

$mensagem = null;
$erros = [];

if (isset($_POST['salvar'])) {
    $nomePadre           = $_POST['nomePadre']           ?? '';
    $dataNascimentoPadre = $_POST['dataNascimentoPadre'] ?? '';
    $CPF                 = $_POST['CPF']                 ?? '';
    $RG                  = $_POST['RG']                  ?? '';
    $telefonePadre       = $_POST['telefonePadre']       ?? '';
    $emailPadre          = $_POST['emailPadre']          ?? '';
    $dataOrdenacao       = $_POST['dataOrdenacao']       ?? '';
    $paroquiaAtual       = $_POST['paroquiaAtual']       ?? '';
    $status              = $_POST['status']              ?? 1;
    $novaSenha           = $_POST['senhaPadre']          ?? '';

    // Normalizações
    $cpfLimpo   = preg_replace('/\D+/', '', $CPF);
    $telDigitos = preg_replace('/\D+/', '', $telefonePadre);

    // ---------- VALIDAÇÕES ----------

    // Nome
    if ($nomePadre === '') {
        $erros[] = 'O nome completo é obrigatório.';
    } elseif (mb_strlen($nomePadre) < 3) {
        $erros[] = 'O nome deve ter pelo menos 3 caracteres.';
    }

    // E-mail – obrigatório, formato, único no sistema
    if ($emailPadre === '') {
        $erros[] = 'O e-mail é obrigatório.';
    } elseif (!filter_var($emailPadre, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um e-mail válido.';
    } elseif (email_em_uso($pdo, $emailPadre, 'padre', (int)$id)) {
        $erros[] = 'Já existe outro cadastro utilizando este e-mail no sistema.';
    }

    // Data de nascimento
    $dtNasc = null;
    if ($dataNascimentoPadre === '') {
        $erros[] = 'A data de nascimento é obrigatória.';
    } else {
        $dtNasc = DateTime::createFromFormat('Y-m-d', $dataNascimentoPadre);
        if (!$dtNasc || $dtNasc->format('Y-m-d') !== $dataNascimentoPadre) {
            $erros[] = 'Informe uma data de nascimento válida.';
        } else {
            $hoje = new DateTime('today');
            if ($dtNasc > $hoje) {
                $erros[] = 'A data de nascimento não pode ser no futuro.';
            }
            if ($dtNasc > $hoje->modify('-25 years')) {
                $erros[] = 'O sacerdote deve ter pelo menos 25 anos de idade.';
            }
        }
    }

    // Telefone
    if ($telefonePadre === '') {
        $erros[] = 'O telefone é obrigatório.';
    } elseif (strlen($telDigitos) < 10) {
        $erros[] = 'Informe um telefone válido com DDD.';
    }

    // Paróquia atual
    if ($paroquiaAtual === '') {
        $erros[] = 'A paróquia atual é obrigatória.';
    }

    // CPF
    if ($CPF === '') {
        $erros[] = 'O CPF é obrigatório.';
    } elseif (!validarCPF($CPF)) {
        $erros[] = 'Informe um CPF válido.';
    } else {
        // Verifica se o CPF já está cadastrado em OUTRO padre
        try {
            $stmtCheckCPF = $pdo->prepare("SELECT COUNT(*) FROM padre WHERE CPF = ? AND idPadre <> ?");
            $stmtCheckCPF->execute([$cpfLimpo, $id]);
            $cpfExiste = $stmtCheckCPF->fetchColumn();

            if ($cpfExiste > 0) {
                $erros[] = 'Já existe um sacerdote cadastrado com este CPF.';
            }
        } catch (PDOException $e) {
            $erros[] = 'Não foi possível verificar CPF duplicado.';
        }
    }

    // RG
    if ($RG === '') {
        $erros[] = 'O RG é obrigatório.';
    } elseif (strlen(preg_replace('/\s+/', '', $RG)) < 4) {
        $erros[] = 'Informe um RG válido.';
    }

    // Data de ordenação (AGORA OPCIONAL)
// Só valida se o campo foi preenchido
if ($dataOrdenacao !== '') {
    $dtOrd = DateTime::createFromFormat('Y-m-d', $dataOrdenacao);
    if (!$dtOrd || $dtOrd->format('Y-m-d') !== $dataOrdenacao) {
        $erros[] = 'Informe uma data de ordenação válida.';
    } else {
        $hoje = new DateTime('today');
        if ($dtOrd > $hoje) {
            $erros[] = 'A data de ordenação não pode ser no futuro.';
        }
        if ($dtNasc && $dtOrd < $dtNasc) {
            $erros[] = 'A ordenação não pode ser anterior à data de nascimento.';
        }
    }
}


    // Se houver erros, monta mensagem única
    if (!empty($erros)) {
        // junta tudo numa mensagem só para o alert
        $mensagem = 'Por favor, corrija os seguintes erros: ' . implode(' ', $erros);
    } else {
        // 2) trata senha (mesmo esquema que já fizemos)
        if ($novaSenha !== '') {
            $senhaParaSalvar = password_hash($novaSenha, PASSWORD_DEFAULT);
        } else {
            $senhaParaSalvar = $padre['senhaPadre'];
        }

        $sql = "UPDATE padre SET 
            nomePadre = ?, 
            dataNascimentoPadre = ?, 
            CPF = ?, 
            RG = ?, 
            telefonePadre = ?, 
            emailPadre = ?, 
            dataOrdenacao = ?, 
            paroquiaAtual = ?, 
            senhaPadre = ?, 
            status = ?
            WHERE idPadre = ?";
        
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([
            $nomePadre,
            $dataNascimentoPadre,
            $cpfLimpo,              // CPF só com dígitos
            $RG,
            $telefonePadre,
            $emailPadre,
            $dataOrdenacao,
            $paroquiaAtual,
            $senhaParaSalvar,
            $status,
            $id
        ]);

        if ($ok) {
            header('Location: padre-listar.php?editado=1');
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
    <title>Alterar Sacerdote - Lux Ecclesiae</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Tema Lux Ecclesiae -->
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
                <i class="bi bi-cross me-3" style="font-size: 1.8rem; color:#c6a34f;"></i>
                <h3 class="m-0">Alterar Dados do Sacerdote</h3>
            </div>
        </div>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

        <form method="post" class="card p-4 shadow-sm border-0">

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="nomePadre" class="form-label">Nome Completo*</label>
                    <input type="text" name="nomePadre" id="nomePadre" class="form-control" required
                           value="<?= htmlspecialchars($padre['nomePadre']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="dataNascimentoPadre" class="form-label">Nascimento*</label>
                    <input type="date" name="dataNascimentoPadre" id="dataNascimentoPadre" class="form-control"
                           value="<?= htmlspecialchars($padre['dataNascimentoPadre']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="dataOrdenacao" class="form-label">Data de Ordenação*</label>
                    <input type="date" name="dataOrdenacao" id="dataOrdenacao" class="form-control"
                           value="<?= htmlspecialchars($padre['dataOrdenacao']) ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="CPF" class="form-label">CPF*</label>
                    <input type="text" name="CPF" id="CPF" class="form-control"
                           value="<?= htmlspecialchars($padre['CPF']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="RG" class="form-label">RG*</label>
                    <input type="text" name="RG" id="RG" class="form-control"
                           value="<?= htmlspecialchars($padre['RG']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="telefonePadre" class="form-label">Telefone*</label>
                    <input type="text" name="telefonePadre" id="telefonePadre" class="form-control"
                           value="<?= htmlspecialchars($padre['telefonePadre']) ?>">
                </div>
                <div class="col-md-3">
                    <label for="emailPadre" class="form-label">Email*</label>
                    <input type="email" name="emailPadre" id="emailPadre" class="form-control"
                           value="<?= htmlspecialchars($padre['emailPadre']) ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="senhaPadre" class="form-label">Nova Senha (opcional)</label>
                    <input type="password" name="senhaPadre" id="senhaPadre" class="form-control"
                           placeholder="Preencha para alterar a senha">
                </div>
                <div class="col-md-9">
                    <label class="form-label">Status</label><br>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="status" id="sim" value="1"
                               <?= $padre['status'] == 1 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="sim">Ativo</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="status" id="nao" value="0"
                               <?= $padre['status'] == 0 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="nao">Inativo</label>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="paroquiaAtual" class="form-label">Paróquia Atual*</label>
                <input type="text" name="paroquiaAtual" id="paroquiaAtual" class="form-control"
                       value="<?= htmlspecialchars($padre['paroquiaAtual']) ?>">
            </div>

            <div class="text-end mt-4">
                <button name="salvar" type="submit" class="btn btn-outline-warning me-2">
                    <i class="bi bi-save"></i> Salvar Alterações
                </button>
                <a href="padre-listar.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </form>
    </div>
</body>
</html>

<?php
require_once 'conexao.php';
require_once 'validacao-email.php';


// Ativar erros no ambiente local
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Verifica o ID (filtra para inteiro)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: usuario-listar.php');
    exit;
}

// Busca o fiel paroquial
$stmt = $pdo->prepare("SELECT * FROM usuario WHERE idUsuario = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    die("Fiel não encontrado.");
}

// Mensagens e erros
$mensagem = null;
$erros = [];

// Carrega valores iniciais a partir do banco (para exibir no formulário)
$nome = $usuario['nome'] ?? '';
$email = $usuario['email'] ?? '';
$dataNascimento = $usuario['dataNascimento'] ?? '';
$sexo = $usuario['sexo'] ?? '';
$estadoCivil = $usuario['estadoCivil'] ?? '';
$telefone = $usuario['telefone'] ?? '';
$pastoraisMovimentos = $usuario['pastoraisMovimentos'] ?? '';

$batismo = (int)($usuario['batismo'] ?? 0);
$crisma = (int)($usuario['crisma'] ?? 0);
$primEuc = (int)($usuario['primEuc'] ?? 0);
$matrimonio = (int)($usuario['matrimonio'] ?? 0);
$ordem = (int)($usuario['ordem'] ?? 0);
$dizimista = (int)($usuario['dizimista'] ?? 0);

// Atualiza registro
if (isset($_POST['salvar'])) {

    // Função para limpar entrada
    $limpar = function (string $campo): string {
        return isset($_POST[$campo]) ? trim($_POST[$campo]) : '';
    };

    // Lê os campos do POST (sobrescrevendo os valores vindos do banco)
    $nome = $limpar('nome');
    $email = $limpar('email');
    $dataNascimento = $limpar('dataNascimento');
    $sexo = $limpar('sexo');
    $estadoCivil = $limpar('estadoCivil');
    $telefone = $limpar('telefone');
    $pastoraisMovimentos = $limpar('pastoraisMovimentos');

    // Sacramentos e dizimista (radio "0" ou "1")
    $batismo   = (isset($_POST['batismo'])   && $_POST['batismo'] === '1')   ? 1 : 0;
    $crisma    = (isset($_POST['crisma'])    && $_POST['crisma'] === '1')    ? 1 : 0;
    $primEuc   = (isset($_POST['primEuc'])   && $_POST['primEuc'] === '1')   ? 1 : 0;
    $matrimonio= (isset($_POST['matrimonio'])&& $_POST['matrimonio'] === '1')? 1 : 0;
    $ordem     = (isset($_POST['ordem'])     && $_POST['ordem'] === '1')     ? 1 : 0;
    $dizimista = (isset($_POST['dizimista']) && $_POST['dizimista'] === '1') ? 1 : 0;

    // -------------
    // VALIDAÇÕES
    // -------------

    // Nome
    if ($nome === '') {
        $erros['nome'] = 'O nome completo é obrigatório.';
    } elseif (mb_strlen($nome) < 3) {
        $erros['nome'] = 'O nome deve ter pelo menos 3 caracteres.';
    }

    // E-mail – obrigatório, formato válido e único em TODO o sistema
if ($email === '') {
    $erros['email'] = 'O e-mail é obrigatório.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros['email'] = 'Informe um e-mail válido.';
} elseif (email_em_uso($pdo, $email, 'usuario', (int)$id)) {
    // usa helper global: procura em usuario, padre e funcionario,
    // ignorando este próprio idUsuario
    $erros['email'] = 'Já existe outro cadastro utilizando este e-mail no sistema.';
}

    
    // Data de nascimento
    if ($dataNascimento === '') {
        $erros['dataNascimento'] = 'A data de nascimento é obrigatória.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $dataNascimento);

        if (!$dt || $dt->format('Y-m-d') !== $dataNascimento) {
            $erros['dataNascimento'] = 'Informe uma data de nascimento válida.';
        } else {
            $hoje = new DateTime('today');
            if ($dt > $hoje) {
                $erros['dataNascimento'] = 'A data de nascimento não pode ser no futuro.';
            }
        }
    }

    // Sexo
    $sexosValidos = ['Masculino', 'Feminino', 'Outro'];
    if ($sexo === '' || !in_array($sexo, $sexosValidos, true)) {
        $erros['sexo'] = 'Selecione uma opção de sexo válida.';
    }

    // Estado civil
    $estadosValidos = ['Solteiro(a)', 'Casado(a)', 'Divorciado(a)', 'Viúvo(a)'];
    if ($estadoCivil === '' || !in_array($estadoCivil, $estadosValidos, true)) {
        $erros['estadoCivil'] = 'Selecione um estado civil válido.';
    }

    // Telefone
    if ($telefone === '') {
        $erros['telefone'] = 'O telefone é obrigatório.';
    } else {
        $digitos = preg_replace('/\D+/', '', $telefone);
        if (strlen($digitos) < 8) {
            $erros['telefone'] = 'Informe um telefone válido com DDD e número.';
        }
    }

    // Se não houver erros, faz o UPDATE
    if (empty($erros)) {
        $sql = "UPDATE usuario SET 
            nome = ?, 
            email = ?, 
            sexo = ?, 
            estadoCivil = ?, 
            telefone = ?, 
            dataNascimento = ?, 
            dizimista = ?, 
            batismo = ?, 
            crisma = ?, 
            primEuc = ?, 
            pastoraisMovimentos = ?, 
            matrimonio = ?, 
            ordem = ?
            WHERE idUsuario = ?";

        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute([
            $nome,
            $email,
            $sexo,
            $estadoCivil,
            $telefone,
            $dataNascimento,
            $dizimista,
            $batismo,
            $crisma,
            $primEuc,
            $pastoraisMovimentos,
            $matrimonio,
            $ordem,
            $id
        ]);

        if ($ok) {
            header('Location: usuario-listar.php?editado=1');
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
    <title>Alterar Fiel Paroquial - Lux Ecclesiae</title>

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

        .form-control:focus,
        .form-select:focus {
            border-color: #c6a34f;
            box-shadow: 0 0 0 0.15rem rgba(198, 163, 79, .25);
        }

        .sacr-tile {
            background: #fff;
            border: 1px solid rgba(198, 163, 79, .30);
            border-radius: 12px;
            padding: 14px
        }

        .sacr-title {
            font-weight: 600;
            color: #1f1b18
        }

        .sacr-icon {
            font-size: 1.2rem;
            color: #c6a34f
        }

        .is-invalid {
            border-color: #dc3545 !important;
        }

        .invalid-feedback {
            display: block;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</head>

<body>
    <?php require_once 'menu.php'; ?>

    <div class="container py-5">

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-people-fill me-3" style="font-size: 1.8rem; color:#c6a34f;"></i>
                <h3 class="m-0">Alterar Fiel Paroquial</h3>
            </div>
        </div>

        <?php if (!empty($mensagem)): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($mensagem) ?></div>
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

        <form method="POST" class="card p-4 shadow-sm border-0">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="nome" class="form-label">Nome Completo*</label>
                    <input
                        type="text"
                        name="nome"
                        id="nome"
                        class="form-control <?= isset($erros['nome']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($nome) ?>"
                        required
                    >
                    <?php if (isset($erros['nome'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['nome']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">Email*</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control <?= isset($erros['email']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >
                    <?php if (isset($erros['email'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['email']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="dataNascimento" class="form-label">Data de Nascimento*</label>
                    <input
                        type="date"
                        name="dataNascimento"
                        id="dataNascimento"
                        class="form-control <?= isset($erros['dataNascimento']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($dataNascimento) ?>"
                        max="<?= date('Y-m-d'); ?>"
                        required
                    >
                    <?php if (isset($erros['dataNascimento'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['dataNascimento']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label for="sexo" class="form-label">Sexo*</label>
                    <select
                        name="sexo"
                        id="sexo"
                        class="form-select <?= isset($erros['sexo']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="" disabled <?= $sexo === '' ? 'selected' : '' ?>>Selecione...</option>
                        <option value="Masculino" <?= $sexo === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                        <option value="Feminino" <?= $sexo === 'Feminino' ? 'selected' : '' ?>>Feminino</option>
                        <option value="Outro" <?= $sexo === 'Outro' ? 'selected' : '' ?>>Outro</option>
                    </select>
                    <?php if (isset($erros['sexo'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['sexo']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label for="estadoCivil" class="form-label">Estado Civil*</label>
                    <select
                        name="estadoCivil"
                        id="estadoCivil"
                        class="form-select <?= isset($erros['estadoCivil']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="" disabled <?= $estadoCivil === '' ? 'selected' : '' ?>>Selecione...</option>
                        <option value="Solteiro(a)" <?= $estadoCivil === 'Solteiro(a)' ? 'selected' : '' ?>>Solteiro(a)</option>
                        <option value="Casado(a)" <?= $estadoCivil === 'Casado(a)' ? 'selected' : '' ?>>Casado(a)</option>
                        <option value="Divorciado(a)" <?= $estadoCivil === 'Divorciado(a)' ? 'selected' : '' ?>>Divorciado(a)</option>
                        <option value="Viúvo(a)" <?= $estadoCivil === 'Viúvo(a)' ? 'selected' : '' ?>>Viúvo(a)</option>
                    </select>
                    <?php if (isset($erros['estadoCivil'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['estadoCivil']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <label for="telefone" class="form-label">Telefone*</label>
                    <input
                        type="text"
                        name="telefone"
                        id="telefone"
                        class="form-control <?= isset($erros['telefone']) ? 'is-invalid' : '' ?>"
                        value="<?= htmlspecialchars($telefone) ?>"
                        placeholder="(11) 99999-9999"
                        required
                    >
                    <?php if (isset($erros['telefone'])): ?>
                        <div class="invalid-feedback"><?= htmlspecialchars($erros['telefone']) ?></div>
                    <?php endif; ?>
                </div>
            </div>


            <hr class="my-4" style="border-top:2px solid #c6a34f;">
            <h5 class="mb-3" style="color:#a7852f; font-family:'Playfair Display', serif;">Sacramentos</h5>

            <div class="row g-3">
                <!-- Batismo -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-droplet sacr-icon"></i><span class="sacr-title">Batismo</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Batismo">
                            <input type="radio" class="btn-check" name="batismo" id="batismo0" value="0"
                                <?= $batismo === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="batismo0">Não</label>
                            <input type="radio" class="btn-check" name="batismo" id="batismo1" value="1"
                                <?= $batismo === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="batismo1">Sim</label>
                        </div>
                    </div>
                </div>

                <!-- Crisma -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-stars sacr-icon"></i><span class="sacr-title">Crisma</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Crisma">
                            <input type="radio" class="btn-check" name="crisma" id="crisma0" value="0"
                                <?= $crisma === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="crisma0">Não</label>
                            <input type="radio" class="btn-check" name="crisma" id="crisma1" value="1"
                                <?= $crisma === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="crisma1">Sim</label>
                        </div>
                    </div>
                </div>

                <!-- Primeira Eucaristia -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-cup sacr-icon"></i><span class="sacr-title">Primeira Eucaristia</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Primeira Eucaristia">
                            <input type="radio" class="btn-check" name="primEuc" id="primEuc0" value="0"
                                <?= $primEuc === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="primEuc0">Não</label>
                            <input type="radio" class="btn-check" name="primEuc" id="primEuc1" value="1"
                                <?= $primEuc === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="primEuc1">Sim</label>
                        </div>
                    </div>
                </div>

                <!-- Matrimônio -->
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-heart sacr-icon"></i><span class="sacr-title">Matrimônio</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Matrimônio">
                            <input type="radio" class="btn-check" name="matrimonio" id="matrimonio0" value="0"
                                <?= $matrimonio === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="matrimonio0">Não</label>
                            <input type="radio" class="btn-check" name="matrimonio" id="matrimonio1" value="1"
                                <?= $matrimonio === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="matrimonio1">Sim</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ordenado e Dizimista -->
            <div class="row g-3 mt-1">
                <div class="col-12 col-md-6">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-award sacr-icon"></i><span class="sacr-title">Ordenado</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Ordenado">
                            <input type="radio" class="btn-check" name="ordem" id="ordem0" value="0"
                                <?= $ordem === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="ordem0">Não</label>
                            <input type="radio" class="btn-check" name="ordem" id="ordem1" value="1"
                                <?= $ordem === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="ordem1">Sim</label>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <div class="sacr-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-coin sacr-icon"></i><span class="sacr-title">Dizimista</span>
                        </div>
                        <div class="btn-group w-100" role="group" aria-label="Dizimista">
                            <input type="radio" class="btn-check" name="dizimista" id="diz0" value="0"
                                <?= $dizimista === 0 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-secondary" for="diz0">Não</label>
                            <input type="radio" class="btn-check" name="dizimista" id="diz1" value="1"
                                <?= $dizimista === 1 ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-success" for="diz1">Sim</label>
                        </div>
                    </div>
                </div>
            </div>


            <div class="text-end mt-4">
                <button name="salvar" type="submit" class="btn btn-outline-warning me-2">
                    <i class="bi bi-save"></i> Salvar Alterações
                </button>
                <a href="usuario-listar.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </form>
    </div>
</body>

</html>

<?php
require_once 'conexao.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: movimentacoes.php');
    exit;
}

/* ===== 1) Buscar movimentação ===== */
$stmt = $pdo->prepare("SELECT * FROM movimentacoes WHERE id = ?");
$stmt->execute([$id]);
$mov = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mov) {
    header('Location: movimentacoes.php?erro=notfound');
    exit;
}

/* ===== 2) Atualizar movimentação ===== */
if (isset($_POST['salvar'])) {
    $data = $_POST['data'] ?? null;
    $tipo = $_POST['tipo'] ?? null;
    $origem = $_POST['origem'] ?? null;
    $categoria = $_POST['categoria'] ?? null;
    $valor = $_POST['valor'] ?? null;
    $descricao = $_POST['descricao'] ?? null;

    // Corrige sinais automaticamente
    if ($tipo === 'entrada' && $valor < 0)
        $valor = abs($valor);
    if ($tipo === 'saida' && $valor > 0)
        $valor = -abs($valor);

    if ($data && $tipo && $origem && $categoria && $valor !== null && $descricao) {
        $stmt = $pdo->prepare("
            UPDATE movimentacoes
            SET data = ?, tipo = ?, origem = ?, categoria = ?, valor = ?, descricao = ?
            WHERE id = ?
        ");
        $stmt->execute([$data, $tipo, $origem, $categoria, $valor, $descricao, $id]);
        header('Location: movimentacoes.php?editado=1');
        exit;
    } else {
        $erro = "Preencha todos os campos obrigatórios.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Alterar Movimentação - Lux Ecclesiae</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        /* ======== ESTILO LUX ECCLESIAE INTERNO ======== */
        body {
            background-color: #fdfaf5;
            color: #2e2a26;
            font-family: 'Poppins', sans-serif;
        }

        /* Cabeçalho */
        h3 {
            font-family: 'Playfair Display', serif;
            color: #c6a34f;
            font-weight: 600;
            margin-bottom: 2rem;
        }

        /* Cartão central */
        .card {
            background-color: #ffffff;
            border: 1px solid rgba(198, 163, 79, 0.3);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.12);
        }

        /* Labels */
        label {
            color: #665c45;
            font-weight: 600;
        }

        /* Campos */
        .form-control,
        .form-select {
            border: 1px solid rgba(198, 163, 79, 0.3);
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #c6a34f;
            box-shadow: 0 0 6px rgba(198, 163, 79, 0.4);
        }

        /* Botões */
        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-outline-warning:hover {
            background-color: #c6a34f;
            color: #fff;
            transform: scale(1.03);
        }

        .btn-secondary {
            border-radius: 8px;
            background-color: #44403c;
            border: none;
        }

        .btn-secondary:hover {
            background-color: #5a5450;
        }

        /* Alertas */
        .alert {
            border-radius: 8px;
            font-weight: 500;
        }

        /* Layout */
        .container {
            max-width: 950px;
        }

        /* Espaçamento elegante */
        form .row .col-md-2,
        form .row .col-md-3 {
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    <?php require_once("menu.php"); ?>

    <div class="container py-5">
        <h3 class="text-center">Alterar Movimentação</h3>

        <?php if (isset($erro)): ?>
            <div class="alert alert-danger text-center"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <form method="POST" class="card p-5 shadow-sm border-0 mx-auto">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label">Data*</label>
                    <input type="date" name="data" class="form-control" required
                        value="<?= htmlspecialchars($mov['data']) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Tipo*</label>
                    <select name="tipo" id="tipo" class="form-select" required>
                        <option value="entrada" <?= $mov['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                        <option value="saida" <?= $mov['tipo'] === 'saida' ? 'selected' : '' ?>>Saída</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Origem*</label>
                    <select name="origem" class="form-select" required>
                        <?php
                        $opcoesOrigem = ["Fiéis", "Evento", "Doação", "Compra", "Funcionário"];
                        foreach ($opcoesOrigem as $op) {
                            $sel = $mov['origem'] === $op ? 'selected' : '';
                            echo "<option value='$op' $sel>$op</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Categoria*</label>
                    <select name="categoria" class="form-select" required>
                        <?php
                        $opcoesCategoria = ["Dízimo", "Oferta", "Salário", "Manutenção", "Outros"];
                        foreach ($opcoesCategoria as $cat) {
                            $sel = $mov['categoria'] === $cat ? 'selected' : '';
                            echo "<option value='$cat' $sel>$cat</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <label class="form-label">Valor (R$)*</label>
                    <input type="number" step="0.01" name="valor" id="valor" class="form-control" required
                        value="<?= htmlspecialchars($mov['valor']) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Descrição*</label>
                    <input type="text" name="descricao" class="form-control" required
                        value="<?= htmlspecialchars($mov['descricao']) ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="movimentacoes.php" class="btn btn-secondary px-4">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
                <button name="salvar" type="submit" class="btn btn-outline-warning px-4">
                    <i class="bi bi-save"></i> Salvar Alterações
                </button>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS (necessário para menu dropdown) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const tipo = document.getElementById('tipo');
        const valor = document.getElementById('valor');

        tipo.addEventListener('change', ajustarValor);
        valor.addEventListener('input', ajustarValor);

        function ajustarValor() {
            let v = parseFloat(valor.value) || 0;
            if (tipo.value === 'entrada' && v < 0) valor.value = Math.abs(v);
            if (tipo.value === 'saida' && v > 0) valor.value = -Math.abs(v);
        }
    </script>
</body>

</html>
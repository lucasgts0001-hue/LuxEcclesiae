<?php
require_once 'conexao.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ===== 1) Exclusão ===== */
if (isset($_GET['del'])) {
    $id = (int) $_GET['del'];
    $stmt = $pdo->prepare("DELETE FROM movimentacoes WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ' . $_SERVER['PHP_SELF'] . '?excluido=1');
    exit;
}

/* ===== 2) Inserção ===== */
if (isset($_POST['salvar'])) {
    $data = $_POST['data'] ?? null;
    $tipo = $_POST['tipo'] ?? null; // entrada ou saída
    $origem = $_POST['origem'] ?? null;
    $categoria = $_POST['categoria'] ?? null;
    $valor = $_POST['valor'] ?? null;
    $descricao = $_POST['descricao'] ?? null;

    // Normalização automática do valor
    if ($tipo === 'entrada' && $valor < 0)
        $valor = abs($valor);
    if ($tipo === 'saida' && $valor > 0)
        $valor = -abs($valor);

    if ($data && $tipo && $origem && $categoria && $valor !== null && $descricao) {
        $stmt = $pdo->prepare("
            INSERT INTO movimentacoes (data, tipo, origem, categoria, valor, descricao)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$data, $tipo, $origem, $categoria, $valor, $descricao]);
        header('Location: ' . $_SERVER['PHP_SELF'] . '?ok=1');
        exit;
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?erro=1');
        exit;
    }
}

/* ===== 3) Listagem e totais ===== */
$movs = [];
$stmt = $pdo->query("SELECT * FROM movimentacoes ORDER BY data DESC, id DESC");
$movs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_entrada = $total_saida = 0;
foreach ($movs as $m) {
    if ($m['valor'] > 0)
        $total_entrada += $m['valor'];
    else
        $total_saida += $m['valor'];
}
$saldo = $total_entrada + $total_saida;
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Movimentações Gerais - Lux Ecclesiae</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <style>
        body {
            background-color: #fdfaf5;
            color: #1f1b18;
            font-family: 'Poppins', sans-serif;
        }

        h3 {
            font-family: 'Playfair Display', serif;
            color: #0a213b;
        }

        .card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(240, 220, 153, 0.25);
            border-radius: 10px;
        }

        .table thead {
            background-color: #c6a34f;
            color: #fff;
        }

        .table td.entrada {
            color: #00e676;
            font-weight: 600;
        }

        .table td.saida {
            color: #ff5252;
            font-weight: 600;
        }

        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f;
        }

        .btn-outline-warning:hover {
            background-color: #c6a34f;
            color: #fff;
        }

        .total {
            font-family: 'Playfair Display', serif;
            color: #0a213b;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</head>

<body>

    <?php require_once("menu.php"); ?>

    <div class="container py-5">
        <h3 class="mb-4 text-center">Controle Geral de Movimentações</h3>

        <?php if (isset($_GET['ok'])): ?>
            <div class="alert alert-success">Movimentação registrada com sucesso!</div>
        <?php elseif (isset($_GET['erro'])): ?>
            <div class="alert alert-danger">Preencha todos os campos obrigatórios.</div>
        <?php elseif (isset($_GET['excluido'])): ?>
            <div class="alert alert-warning">Movimentação excluída com sucesso.</div>
        <?php endif; ?>

        <!-- Formulário -->
        <form method="POST" class="card p-4 shadow-sm border-0 mb-5">
            <div class="row mb-3">
                <div class="col-md-2">
                    <label class="form-label">Data*</label>
                    <input type="date" name="data" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipo*</label>
                    <select name="tipo" id="tipo" class="form-select" required>
                        <option value="entrada">Entrada</option>
                        <option value="saida">Saída</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Origem*</label>
                    <select name="origem" class="form-select" required>
                        <option value="">Selecione...</option>
                        <option value="Fiéis">Fiéis</option>
                        <option value="Evento">Evento</option>
                        <option value="Doação">Doação</option>
                        <option value="Compra">Compra</option>
                        <option value="Funcionário">Funcionário</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Categoria*</label>
                    <select name="categoria" class="form-select" required>
                        <option value="">Selecione...</option>
                        <option value="Dízimo">Dízimo</option>
                        <option value="Oferta">Oferta</option>
                        <option value="Salário">Salário</option>
                        <option value="Manutenção">Manutenção</option>
                        <option value="Outros">Outros</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Valor (R$)*</label>
                    <input type="number" step="0.01" name="valor" id="valor" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Descrição*</label>
                <input type="text" name="descricao" class="form-control" required>
            </div>
            <button name="salvar" type="submit" class="btn btn-outline-warning">Registrar Movimentação</button>
        </form>

        <!-- Relatório -->
        <div class="card p-4 shadow-sm border-0">
            <h5 class="mb-3 text-center" style="color:#0a213b;">Relatório Geral de Movimentações</h5>
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Origem</th>
                        <th>Categoria</th>
                        <th>Valor (R$)</th>
                        <th>Descrição</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($movs) === 0): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Nenhuma movimentação registrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movs as $m): ?>
                            <tr>
                            
                                <td><?= date('d/m/Y', strtotime($m['data'])) ?></td>
                                <td><?= ucfirst(htmlspecialchars($m['tipo'])) ?></td>
                                <td><?= htmlspecialchars($m['origem']) ?></td>
                                <td><?= htmlspecialchars($m['categoria']) ?></td>
                                <td class="<?= $m['valor'] >= 0 ? 'entrada' : 'saida' ?>">
                                    <?= number_format($m['valor'], 2, ',', '.') ?>
                                </td>
                                <td><?= htmlspecialchars($m['descricao']) ?></td>
                                <td class="text-center">
                                    <a href="movimentacoes-alterar.php?id=<?= $m['id'] ?>"
                                        class="btn btn-outline-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    </a>
                                    <a href="?del=<?= $m['id'] ?>" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Tem certeza que deseja excluir esta movimentação?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>


         <!--Cores Entrada e Saidas -->
            <div class="row mt-4">
                <div class="col-md-4 text-start">
                    <h6 class="total">Entradas: <span style="color:#00e676;">R$
                            <?= number_format($total_entrada, 2, ',', '.') ?></span></h6>
                </div>
                <div class="col-md-4 text-center">
                    <h6 class="total">Saídas: <span style="color:#ff5252;">R$
                            <?= number_format(abs($total_saida), 2, ',', '.') ?></span></h6>
                </div>
                <div class="col-md-4 text-end">
                    <h6 class="total">Saldo: <span style="color:<?= $saldo >= 0 ? '#00e676' : '#ff5252'; ?>">R$
                            <?= number_format($saldo, 2, ',', '.') ?></span></h6>
                </div>
            </div>
        </div>
    </div>

    <script>
        const tipo = document.getElementById('tipo');
        const valor = document.getElementById('valor');

        tipo.addEventListener('change', () => ajustarValor());
        valor.addEventListener('input', () => ajustarValor());

        function ajustarValor() {
            let v = parseFloat(valor.value) || 0;
            if (tipo.value === 'entrada' && v < 0) valor.value = Math.abs(v);
            if (tipo.value === 'saida' && v > 0) valor.value = -Math.abs(v);
        }
    </script>
</body>

</html>
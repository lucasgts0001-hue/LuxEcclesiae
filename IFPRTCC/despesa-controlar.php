<?php
require_once 'conexao.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* ===== 1) Exclusão de despesa ===== */
if (isset($_GET['del'])) {
    $id = (int) $_GET['del'];
    $stmt = $pdo->prepare("DELETE FROM despesas WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: ' . $_SERVER['PHP_SELF'] . '?excluido=1');
    exit;
}

/* ===== 2) Inserção de nova despesa ===== */
if (isset($_POST['salvar'])) {
    $data_pagamento = $_POST['data_pagamento'] ?? null;
    $id_func = $_POST['id_func'] ?? null;
    $tipo = $_POST['tipo'] ?? null;
    $valor = $_POST['valor'] ?? null;
    $descricao = $_POST['descricao'] ?? null;

    if ($data_pagamento && $id_func && $tipo && $valor !== null && $descricao) {
        $stmt = $pdo->prepare("
            INSERT INTO despesas (data_pagamento, id_func, tipo, valor, descricao)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$data_pagamento, $id_func, $tipo, $valor, $descricao]);

        header('Location: ' . $_SERVER['PHP_SELF'] . '?ok=1');
        exit;
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?erro=1');
        exit;
    }
}

/* ===== 3) Listagem e total ===== */
$despesas = [];
try {
    $stmt = $pdo->query("SELECT * FROM despesas ORDER BY data_pagamento DESC, id DESC");
    $despesas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $despesas = [];
}

$total = 0.00;
foreach ($despesas as $d) {
    $total += (float) $d['valor'];
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Controle de Despesas - Lux Ecclesiae</title>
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
            color: #a7852f;
        }

        .card {
            border-top: 3px solid #c6a34f;
            border-radius: 8px;
        }

        .table thead {
            background-color: #c6a34f;
            color: white;
        }

        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f;
        }

        .btn-outline-warning:hover {
            background-color: #c6a34f;
            color: #fff;
        }
    </style>
</head>

<body>

    <?php require_once("menu.php"); ?>
    <div class="container py-5">
        <h3 class="mb-4">Controle de Despesas Paroquiais</h3>

        <?php if (isset($_GET['ok'])): ?>
            <div class="alert alert-success">Despesa registrada com sucesso!</div>
        <?php elseif (isset($_GET['erro'])): ?>
            <div class="alert alert-danger">Preencha todos os campos obrigatórios.</div>
        <?php elseif (isset($_GET['excluido'])): ?>
            <div class="alert alert-warning">Despesa excluída com sucesso.</div>
        <?php endif; ?>

        <!-- Formulário -->
        <form method="POST" class="card p-4 shadow-sm border-0 mb-5">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Data do Pagamento*</label>
                    <input type="date" name="data_pagamento" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Funcionário*</label>
                    <select name="id_func" class="form-select" required>
                        <option value="">Selecione...</option>
                        <option value="1">Maria da Secretaria</option>
                        <option value="2">Padre João</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tipo*</label>
                    <select name="tipo" class="form-select" required>
                        <option value="salário">Salário</option>
                        <option value="compras">Compras</option>
                        <option value="mensal">Mensal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Valor (R$)*</label>
                    <input type="number" step="0.01" name="valor" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Descrição*</label>
                <input type="text" name="descricao" class="form-control" required>
            </div>
            <button name="salvar" type="submit" class="btn btn-outline-warning">Registrar Despesa</button>
        </form>

        <!-- Relatório -->
        <h4 class="mb-3" style="font-family:'Playfair Display', serif; color:#a7852f;">Relatório de Saídas de Capital
        </h4>
        <div class="card p-4 shadow-sm border-0">
            <table class="table table-striped table-hover align-middle">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Funcionário</th>
                        <th>Tipo</th>
                        <th>Valor (R$)</th>
                        <th>Descrição</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($despesas) === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Nenhuma despesa registrada.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($despesas as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars($d['data_pagamento']) ?></td>
                                <td><?= htmlspecialchars($d['id_func']) ?></td>
                                <td><?= htmlspecialchars($d['tipo']) ?></td>
                                <td><?= number_format((float) $d['valor'], 2, ',', '.') ?></td>
                                <td><?= htmlspecialchars($d['descricao']) ?></td>
                                <td class="text-center">
                                    <a href="despesas-alterar.php?id=<?= $d['id'] ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="?del=<?= $d['id'] ?>" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Tem certeza que deseja excluir esta despesa?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="text-end mt-3">
                <h5 style="color:#7a2e2e;">💰 Total de Despesas: R$ <?= number_format($total, 2, ',', '.') ?></h5>
            </div>
        </div>
    </div>
</body>

</html>
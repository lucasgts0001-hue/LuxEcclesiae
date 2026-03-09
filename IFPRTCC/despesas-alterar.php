<?php
require_once 'conexao.php';
$id = $_GET['id'] ?? null;

if (!$id) {
    header('Location: despesa-controlar.php');
    exit;
}

// Buscar despesa
$stmt = $pdo->prepare("SELECT * FROM despesas WHERE id = ?");
$stmt->execute([$id]);
$despesa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$despesa) {
    die("Despesa não encontrada.");
}

// Atualizar (quando enviar o POST)
if (isset($_POST['atualizar'])) {
    $data_pagamento = $_POST['data_pagamento'];
    $id_func = $_POST['id_func'];
    $tipo = $_POST['tipo'];
    $valor = $_POST['valor'];
    $descricao = $_POST['descricao'];

    $stmt = $pdo->prepare("UPDATE despesas SET data_pagamento=?, id_func=?, tipo=?, valor=?, descricao=? WHERE id=?");
    $stmt->execute([$data_pagamento, $id_func, $tipo, $valor, $descricao, $id]);

    header('Location: despesa-controlar.php?editado=1');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Editar Despesa - Lux Ecclesiae</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php require_once("menu.php"); ?>
    <div class="container py-5">
        <h3 class="mb-4" style="font-family:'Playfair Display', serif; color:#a7852f;">Editar Despesa</h3>
        <form method="POST" class="card p-4 shadow-sm border-0">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Data do Pagamento*</label>
                    <input type="date" name="data_pagamento" value="<?= htmlspecialchars($despesa['data_pagamento']) ?>"
                        class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Funcionário*</label>
                    <select name="id_func" class="form-select" required>
                        <option value="1" <?= $despesa['id_func'] == 1 ? 'selected' : '' ?>>Maria da Secretaria</option>
                        <option value="2" <?= $despesa['id_func'] == 2 ? 'selected' : '' ?>>Padre João</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tipo*</label>
                    <select name="tipo" class="form-select" required>
                        <option value="salário" <?= $despesa['tipo'] == 'salário' ? 'selected' : '' ?>>Salário</option>
                        <option value="compras" <?= $despesa['tipo'] == 'compras' ? 'selected' : '' ?>>Compras</option>
                        <option value="mensal" <?= $despesa['tipo'] == 'mensal' ? 'selected' : '' ?>>Mensal</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Valor (R$)*</label>
                    <input type="number" step="0.01" name="valor" value="<?= htmlspecialchars($despesa['valor']) ?>"
                        class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Descrição*</label>
                <input type="text" name="descricao" value="<?= htmlspecialchars($despesa['descricao']) ?>"
                    class="form-control" required>
            </div>
            <button name="atualizar" type="submit" class="btn btn-outline-warning">Salvar Alterações</button>
            <br>
            <a href="despesa-controlar.php" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</body>

</html>
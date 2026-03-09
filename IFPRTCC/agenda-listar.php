<?php
require_once 'conexao.php';
// require_once 'verifica-sessao.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ========================
   FILTROS
   ======================== */
$data = $_GET['data'] ?? date('Y-m-d');
$idPadre = isset($_GET['padre']) ? (int) $_GET['padre'] : 0;
$status = $_GET['status'] ?? ''; // '', 'agendado','realizado','cancelado'

/* ========================
   AÇÕES RÁPIDAS
   ======================== */
if (isset($_GET['acao'], $_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($_GET['acao'] === 'cancelar') {
        $st = $pdo->prepare("UPDATE ag_agendamento SET status='cancelado' WHERE idAgendamento=?");
        $st->execute([$id]);
        header("Location: " . $_SERVER['PHP_SELF'] . "?padre=$idPadre&data=$data&status=$status");
        exit;
    }
    if ($_GET['acao'] === 'realizar') {
        $st = $pdo->prepare("UPDATE ag_agendamento SET status='realizado' WHERE idAgendamento=?");
        $st->execute([$id]);
        header("Location: " . $_SERVER['PHP_SELF'] . "?padre=$idPadre&data=$data&status=$status");
        exit;
    }
}

/* ========================
   DADOS PARA SELECTS
   ======================== */
$padre = [];
try {
    // nomes conforme seu código: idPadre, nomePadre
    $rs = $pdo->query("SELECT idPadre AS id, nomePadre AS nome FROM padre ORDER BY nomePadre");
    $padre = $rs->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $padre = [];
}

/* ========================
   BUSCA LISTA
   ======================== */
$sql = "SELECT a.idAgendamento, a.idPadre, a.data, a.hora_inicio, a.hora_fim,
               a.fiel_nome, a.fiel_contato, a.observacao, a.status,
               t.nome AS tipo_nome, p.nomePadre AS padre_nome
        FROM ag_agendamento a
        JOIN ag_tipo t ON t.idTipo = a.idTipo
        JOIN padre p   ON p.idPadre = a.idPadre
        WHERE 1=1";
$par = [];

if (!empty($data)) {
    $sql .= " AND a.data = ?";
    $par[] = $data;
}
if (!empty($idPadre)) {
    $sql .= " AND a.idPadre = ?";
    $par[] = $idPadre;
}
if ($status !== '') {
    $sql .= " AND a.status = ?";
    $par[] = $status;
}

$sql .= " ORDER BY a.data, a.hora_inicio";

$st = $pdo->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

/* ========================
   SOMA RESUMO
   ======================== */
$contAg = $contRe = $contCanc = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'agendado')
        $contAg++;
    if ($r['status'] === 'realizado')
        $contRe++;
    if ($r['status'] === 'cancelado')
        $contCanc++;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>Agendamentos - Lux Ecclesiae</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: #fdfaf5;
            color: #1f1b18;
            font-family: 'Poppins', sans-serif
        }

        h3 {
            font-family: 'Playfair Display', serif;
            color: #a7852f
        }

        .card {
            border-top: 3px solid #c6a34f;
            border-radius: 10px
        }

        .table thead {
            background: #c6a34f;
            color: #fff
        }

        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f
        }

        .btn-outline-warning:hover {
            background: #c6a34f;
            color: #fff
        }

        .status-agendado {
            color: #0a7
        }

        .status-realizado {
            color: #2a6
        }

        .status-cancelado {
            color: #c33
        }
    </style>
</head>

<body>

    <?php require_once 'menu.php'; ?>

    <div class="container py-5">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <i class="bi bi-journal-check me-3" style="font-size:1.8rem;color:#c6a34f"></i>
                    <h3 class="m-0">Agendamentos</h3>
                </div>
                <a href="agenda.php" class="btn btn-outline-warning">
                    <i class="bi bi-plus-circle"></i> Novo
                </a>
            </div>
        </div>

        <!-- Filtros -->
        <form method="get" class="card p-3 shadow-sm border-0 mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Data</label>
                    <input type="date" name="data" class="form-control" value="<?= htmlspecialchars($data) ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Padre</label>
                    <select name="padre" class="form-select">
                        <option value="0">Todos</option>
                        <?php foreach ($padre as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= $idPadre == (int) $p['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($p['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Todos</option>
                        <option value="agendado" <?= $status === 'agendado' ? 'selected' : ''; ?>>Agendado</option>
                        <option value="realizado" <?= $status === 'realizado' ? 'selected' : ''; ?>>Realizado</option>
                        <option value="cancelado" <?= $status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
                <div class="col-md-2 text-end">
                    <button class="btn btn-outline-warning w-100"><i class="bi bi-search"></i> Filtrar</button>
                </div>
            </div>
        </form>

        <!-- Resumo -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0">
                    <div class="d-flex justify-content-between">
                        <span>Agendados</span><span class="status-agendado fw-bold"><?= $contAg ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0">
                    <div class="d-flex justify-content-between">
                        <span>Realizados</span><span class="status-realizado fw-bold"><?= $contRe ?></span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card p-3 shadow-sm border-0">
                    <div class="d-flex justify-content-between">
                        <span>Cancelados</span><span class="status-cancelado fw-bold"><?= $contCanc ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela -->
        <div class="card p-3 shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Horário</th>
                            <th>Padre</th>
                            <th>Tipo</th>
                            <th>Fiel</th>
                            <th>Status</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">Nenhum agendamento encontrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($r['data'])) ?></td>
                                    <td><?= substr($r['hora_inicio'], 0, 5) ?>–<?= substr($r['hora_fim'], 0, 5) ?></td>
                                    <td><?= htmlspecialchars($r['padre_nome']) ?></td>
                                    <td><?= htmlspecialchars($r['tipo_nome']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($r['fiel_nome']) ?>
                                        <?php if (!empty($r['fiel_contato'])): ?>
                                            <div class="text-muted small"><?= htmlspecialchars($r['fiel_contato']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($r['status'] === 'agendado'): ?>
                                            <span class="badge bg-primary text-light border status-agendado">Agendado</span>
                                        <?php elseif ($r['status'] === 'realizado'): ?>
                                            <span class="badge badge bg-success text-light border status-realizado">Realizado</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger text-light border status-cancelado">Cancelado</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($r['status'] === 'agendado'): ?>
                                            <a class="btn btn-sm btn-success" title="Marcar como realizado"
                                                href="?acao=realizar&id=<?= (int) $r['idAgendamento'] ?>&padre=<?= $idPadre ?>&data=<?= $data ?>&status=<?= $status ?>">
                                                <i class="bi bi-check2-circle"></i>
                                            </a>
                                            <a class="btn btn-sm btn-danger" title="Cancelar"
                                                href="?acao=cancelar&id=<?= (int) $r['idAgendamento'] ?>&padre=<?= $idPadre ?>&data=<?= $data ?>&status=<?= $status ?>"
                                                onclick="return confirm('Cancelar este agendamento?')">
                                                <i class="bi bi-x-circle"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

</body>

</html>
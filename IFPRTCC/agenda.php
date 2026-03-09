<?php
require_once 'conexao.php';
// require_once 'verifica-sessao.php'; // se quiser exigir login

ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ========================
   CONFIGS DO FORM / REGRAS
   ======================== */
$TIME_STEP_MIN = 15;   // grade de horários no combo
$DEFAULT_START = '08:00';
$DEFAULT_END = '18:00';
$BUFFER_MIN = 5;    // minutinhos de respiro entre atendimentos
$ENFORCE_AVAIL = false; // true = exige estar dentro de ag_disponibilidade_semana
$ENFORCE_BLOCKS = true;  // true = respeita ag_bloqueio (global/padre)

/* ========================
   HELPERS
   ======================== */
function timesBetween($startHHMM, $endHHMM, $stepMin)
{
    $out = [];
    [$sh, $sm] = array_map('intval', explode(':', $startHHMM));
    [$eh, $em] = array_map('intval', explode(':', $endHHMM));
    $s = $sh * 3600 + $sm * 60;
    $e = $eh * 3600 + $em * 60;
    for ($t = $s; $t <= $e; $t += $stepMin * 60) {
        $out[] = gmdate('H:i', $t);
    }
    return $out;
}
function addMinutes($hhmm, $minutes)
{
    [$h, $m] = array_map('intval', explode(':', $hhmm));
    $sec = $h * 3600 + $m * 60 + $minutes * 60;
    return gmdate('H:i:s', $sec);
}
function overlap($iniA, $fimA, $iniB, $fimB)
{
    return ($iniA < $fimB) && ($fimA > $iniB);
}

/* ========================
   CARREGAR PADRES E TIPOS
   ======================== */
$padre = [];
try {
    // AJUSTE AQUI se sua tabela/colunas forem diferentes
    $rs = $pdo->query("SELECT idPadre AS id, nomePadre AS nome FROM padre WHERE status = 1 ORDER BY nome");
    $padre = $rs->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $padre = [];
}

$tipos = [];
try {
    $rs = $pdo->query("SELECT idTipo, nome, duracao_minutos FROM ag_tipo ORDER BY nome");
    $tipos = $rs->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $tipos = [];
}

/* ========================
   PROCESSAR SUBMISSÃO
   ======================== */
$msg = null;
if (isset($_POST['salvar'])) {
    try {
        $idPadre = (int) ($_POST['idPadre'] ?? 0);
        $idTipo = (int) ($_POST['idTipo'] ?? 0);
        $data = $_POST['data'] ?? null; // yyyy-mm-dd
        $horaInicio = $_POST['hora_inicio'] ?? null; // HH:MM
        $fielNome = trim($_POST['fiel_nome'] ?? '');
        $fielContato = trim($_POST['fiel_contato'] ?? '');
        $observacao = trim($_POST['observacao'] ?? '');
        $criadoPor = $_SESSION['id'] ?? null; // opcional

        // depois de ler $idPadre, $idTipo, $data, $horaInicio...
        $chk = $pdo->prepare("SELECT status FROM padre WHERE idPadre = ?");
        $chk->execute([$idPadre]);
        $stPadre = $chk->fetchColumn();

        if ((int) $stPadre !== 1) {
            throw new Exception("Este sacerdote está inativo e não pode receber agendamentos.");
        }


        // if (!$idPadre || !$idTipo || !$data || !$horaInicio || !$fielNome) {
        //     throw new Exception("Preencha todos os campos obrigatórios.");
        // }

        // 1) duração do tipo
        $stmt = $pdo->prepare("SELECT duracao_minutos FROM ag_tipo WHERE idTipo = ?");
        $stmt->execute([$idTipo]);
        $duracaoMin = (int) $stmt->fetchColumn();
        if ($duracaoMin <= 0)
            $duracaoMin = 15;

        // 2) calcula hora_fim + buffer
        $horaInicioFull = $horaInicio . ':00';
        $horaFim = addMinutes($horaInicio, $duracaoMin);
        if ($BUFFER_MIN > 0) {
            $horaFim = addMinutes(substr($horaFim, 0, 5), $BUFFER_MIN);
        }

        // 3) (opcional) validar disponibilidade semanal
        if ($ENFORCE_AVAIL) {
            $dow = (int) date('w', strtotime($data)); // 0=Dom..6=Sáb
            $okJanela = false;

            $q = $pdo->prepare("SELECT hora_inicio, hora_fim FROM ag_disponibilidade_semana
                                WHERE idPadre = ? AND dia_semana = ? AND ativo = 1");
            $q->execute([$idPadre, $dow]);
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $j) {
                if ($j['hora_inicio'] <= $horaInicioFull && $j['hora_fim'] >= $horaFim) {
                    $okJanela = true;
                    break;
                }
            }
            if (!$okJanela) {
                throw new Exception("Horário fora da disponibilidade semanal do padre.");
            }
        }

        // 4) validar bloqueios (global e do padre)
        if ($ENFORCE_BLOCKS) {
            $qb = $pdo->prepare("SELECT hora_inicio, hora_fim
                                 FROM ag_bloqueio
                                 WHERE (idPadre = :padre OR idPadre IS NULL)
                                   AND data = :data");
            $qb->execute([':padre' => $idPadre, ':data' => $data]);
            $bloqueado = false;
            foreach ($qb->fetchAll(PDO::FETCH_ASSOC) as $b) {
                $bi = $b['hora_inicio'] ?? '00:00:00';
                $bf = $b['hora_fim'] ?? '23:59:59';
                if (overlap($horaInicioFull, $horaFim, $bi, $bf)) {
                    $bloqueado = true;
                    break;
                }
            }
            if ($bloqueado)
                throw new Exception("Horário bloqueado para esta data.");
        }

        // 5) checar conflito de horário (mesmo padre, mesmo dia)
        $qc = $pdo->prepare("SELECT COUNT(*) FROM ag_agendamento
                             WHERE idPadre = ? AND data = ? AND status <> 'cancelado'
                               AND (hora_inicio < ? ) AND (hora_fim > ?)");
        $qc->execute([$idPadre, $data, $horaFim, $horaInicioFull]);
        if ($qc->fetchColumn() > 0) {
            throw new Exception("Já existe agendamento para este padre nesse horário.");
        }

        // 6) inserir
        $ins = $pdo->prepare("INSERT INTO ag_agendamento
            (idPadre, idTipo, data, hora_inicio, hora_fim, fiel_nome, fiel_contato, observacao, status, criado_por)
            VALUES (?,?,?,?,?,?,?,?, 'agendado', ?)");
        $ok = $ins->execute([
            $idPadre,
            $idTipo,
            $data,
            $horaInicioFull,
            $horaFim,
            $fielNome,
            $fielContato,
            $observacao,
            $criadoPor
        ]);

        $msg = $ok ? ['type' => 'success', 'text' => 'Agendamento criado com sucesso.']
            : ['type' => 'danger', 'text' => 'Erro ao salvar agendamento.'];

    } catch (Throwable $e) {
        $msg = ['type' => 'danger', 'text' => $e->getMessage()];
    }
}


/* ========================
   UI
   ======================== */
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>Novo Agendamento - Lux Ecclesiae</title>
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

        .btn-outline-warning {
            border-color: #c6a34f;
            color: #c6a34f
        }

        .btn-outline-warning:hover {
            background: #c6a34f;
            color: #fff
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #c6a34f;
            box-shadow: 0 0 0 .15rem rgba(198, 163, 79, .25)
        }
    </style>
</head>

<body>

    <?php require_once 'menu.php'; ?>

    <div class="container py-5">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex align-items-center">
                <i class="bi bi-calendar-check me-3" style="font-size:1.8rem;color:#c6a34f"></i>
                <h3 class="m-0">Novo Agendamento</h3>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-<?= htmlspecialchars($msg['type']) ?>"><?= htmlspecialchars($msg['text']) ?></div>
        <?php endif; ?>

        <form method="post" class="card p-4 shadow-sm border-0">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Padre*</label>
                    <select name="idPadre" class="form-select" required>
                        <option value="" disabled selected>Selecione...</option>
                        <?php foreach ($padre as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tipo*</label>
                    <select name="idTipo" id="idTipo" class="form-select" required>
                        <option value="" disabled selected>Selecione...</option>
                        <?php foreach ($tipos as $t): ?>
                            <option value="<?= (int) $t['idTipo'] ?>" data-dur="<?= (int) $t['duracao_minutos'] ?>">
                                <?= htmlspecialchars($t['nome']) ?> (<?= (int) $t['duracao_minutos'] ?> min)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Data*</label>
                    <input type="date" name="data" id="data" class="form-control" required min="<?= date('Y-m-d') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Hora de início*</label>
                    <select name="hora_inicio" id="hora_inicio" class="form-select" required>
                        <?php foreach (timesBetween($DEFAULT_START, $DEFAULT_END, $TIME_STEP_MIN) as $t): ?>
                            <option value="<?= $t ?>"><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Grade de <?= $TIME_STEP_MIN ?> em <?= $TIME_STEP_MIN ?> minutos</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Nome do fiel*</label>
                    <input type="text" name="fiel_nome" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Contato do fiel</label>
                    <input type="text" name="fiel_contato" class="form-control" placeholder="(xx) xxxxx-xxxx">
                </div>

                <div class="col-12">
                    <label class="form-label">Observação</label>
                    <textarea name="observacao" class="form-control" rows="2"></textarea>
                </div>
            </div>

            <div class="text-end mt-4">
                <a href="agenda-listar.php" class="btn btn-outline-secondary">Ver Agendamentos</a>

                <button type="submit" name="salvar" class="btn btn-outline-warning">
                    <i class="bi bi-save"></i> Agendar
                </button>
            </div>
        </form>
    </div>

    <script>
        // (UX) Mostra a duração do tipo escolhido ao lado da hora (opcional)
        document.getElementById('idTipo')?.addEventListener('change', function () {
            const opt = this.selectedOptions[0];
            if (!opt) return;
            const dur = parseInt(opt.getAttribute('data-dur') || '0', 10);
            // Aqui você pode, se quiser, recalcular uma hora de fim e exibir num span.
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

</body>

</html>
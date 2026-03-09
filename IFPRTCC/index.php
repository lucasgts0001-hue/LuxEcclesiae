<?php

// exibe mensagem vinda por GET (opcional)

$mensagem = $_GET['mensagem'] ?? '';
$old_email = $_GET['email'] ?? '';

?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Login - Lux Ecclesiae</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{background:#fdfaf5;color:#1f1b18;font-family:'Poppins',sans-serif}
    .card{max-width:440px;margin:9vh auto;background:#fff;border:1px solid rgba(198,163,79,.3);
          border-radius:12px;box-shadow:0 8px 22px rgba(0,0,0,.08)}
    h5{font-family:'Playfair Display',serif;color:#c6a34f;font-weight:600}
    .form-control{border-radius:8px;border:1px solid rgba(198,163,79,.35)}
    .form-control:focus{border-color:#c6a34f;box-shadow:0 0 6px rgba(198,163,79,.35)}
    .btn-theme{border-color:#c6a34f;color:#c6a34f;font-weight:600;border-radius:8px}
    .btn-theme:hover{background:#c6a34f;color:#fff}
  </style>
</head>
<body>

<div class="card p-4">
  <h5 class="mb-3 text-center">Acessar o sistema</h5>

  <?php if($mensagem): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($mensagem) ?></div>
  <?php endif; ?>

  <form action="autenticacao.php" method="POST" novalidate>
    <div class="mb-3">
      <label for="email" class="form-label">E-mail</label>
      <input type="email" class="form-control" id="email" name="email" required value="<?= htmlspecialchars($old_email) ?>">
    </div>
    <div class="mb-3">
      <label for="senha" class="form-label">Senha</label>
      <input type="password" class="form-control" id="senha" name="senha" required minlength="3">
    </div>
    <button type="submit" class="btn btn-outline-warning btn-theme w-100" name="entrar">Entrar</button>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

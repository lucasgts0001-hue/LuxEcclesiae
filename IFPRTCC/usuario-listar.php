<?php
require_once 'conexao.php';

// Exibir erros (durante desenvolvimento)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ====== EXCLUSÃO ======
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM usuario WHERE idUsuario = ?");
    $stmt->execute([$id]);
    $mensagem = "Usuário excluído com sucesso!";
}

// ====== PESQUISA ======
$pesquisa = $_POST['pesquisa'] ?? '';
if (!empty($pesquisa)) {
    $stmt = $pdo->prepare("SELECT * FROM usuario WHERE nome LIKE ? OR email LIKE ? ORDER BY idUsuario DESC");
    $stmt->execute(["%$pesquisa%", "%$pesquisa%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM usuario ORDER BY idUsuario DESC");
}
$resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listagem de Usuários - Lux Ecclesiae</title>

    <!-- Bootstrap e Ícones -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Estilo Lux Ecclesiae -->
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
        .btn-danger {
            background-color: #7a2e2e;
            border: none;
        }
        .btn-danger:hover {
            background-color: #5a1e1e;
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
</head>

<body>
    <?php require_once 'menu.php'; ?>

    <div class="container py-5">
        <!-- Cabeçalho -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <i class="bi bi-people-fill me-3" style="font-size: 1.8rem; color:#c6a34f;"></i>
                    <h3 class="m-0">Listagem de Fiéis Paroquiais</h3>
                </div>

                <form class="d-flex" method="post">
                    <input class="form-control me-2" type="text" name="pesquisa" placeholder="Pesquisar usuário..." value="<?= htmlspecialchars($pesquisa) ?>">
                    <button class="btn btn-outline-warning" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>
        </div>
        

        <!-- Mensagem de exclusão -->
        <?php if (isset($mensagem)): ?>
            <div class="alert alert-success text-center"><?= htmlspecialchars($mensagem) ?></div>
        <?php endif; ?>

         <!-- ✅ Botão NOVO USUÁRIO logo abaixo do cabeçalho -->
    <div class="text-end mb-3">
        <a href="usuario-cadastrar.php" class="btn btn-outline-warning">
            <i class="bi bi-person-plus"></i> Novo Cadastro de Fiél
        </a>
    </div>

        <!-- Tabela de usuários -->
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nome</th>
                            <th scope="col">Email</th>
                            <th scope="col">Batisado</th>
                            <th scope="col">Crismado</th>
                            <th scope="col">Casado</th>
                            <th scope="col">Ordenado</th>
                            <th scope="col">Dizimista</th>
                            <th scope="col" class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($resultado) === 0): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Nenhum usuário encontrado.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($resultado as $linha): ?>
                                <tr>
                                    <td><?= htmlspecialchars($linha['idUsuario']) ?></td>
                                    <td><?= htmlspecialchars($linha['nome']) ?></td>
                                    <td><?= htmlspecialchars($linha['email']) ?></td>
                                    <td><?= $linha['batismo'] ? 'Sim' : 'Não' ?></td>
                                    <td><?= $linha['crisma'] ? 'Sim' : 'Não' ?></td>
                                    <td><?= $linha['matrimonio'] ? 'Sim' : 'Não' ?></td>
                                    <td><?= $linha['ordem'] ? 'Sim' : 'Não' ?></td>
                                    <td><?= $linha['dizimista'] ? 'Sim' : 'Não' ?></td>
                                    <td class="text-center">
                                        <a href="usuario-alterar.php?id=<?= $linha['idUsuario'] ?>" class="btn btn-outline-warning btn-sm">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <a href="?id=<?= $linha['idUsuario'] ?>" class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Confirma exclusão deste usuário?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

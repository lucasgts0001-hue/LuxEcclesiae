<?php
require_once("conexao.php");
session_start(); // para exibir nome e permitir logout
require_once('verifica-sessao.php');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lux Ecclesiae</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        :root {
            --bg-top: #0a213b;
            --bg-bottom: #0e3b6e;
            --gold: #f0dc99;
            --gold-soft: #fff2be;
            --text-main: #ffffff;
            --text-muted: rgba(255,255,255,0.75);
        }

        body {
            background: linear-gradient(180deg, var(--bg-top) 0%, var(--bg-bottom) 100%);
            color: var(--text-main);
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Topbar (usuário + sair) */
        .topbar {
            position: fixed;
            top: 12px;
            right: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 10;
        }
        .user-chip {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(240,220,153,0.35);
            color: var(--gold);
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 0.9rem;
        }
        .btn-logout {
            background-color: var(--gold);
            border: none;
            color: #0a213b;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            transition: background .2s, transform .1s, box-shadow .1s;
        }
        .btn-logout:hover {
            background-color: var(--gold-soft);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(0,0,0,0.35);
        }

        /* Container principal */
        .main-container {
            padding-top: 90px;
            padding-bottom: 40px;
        }

        .content-wrapper {
            max-width: 1100px;
            margin: 0 auto;
            text-align: center;
        }

        /* Logo + título */
        .site-logo {
            width: 150px;
            margin-bottom: 20px;
            transition: transform .3s ease;
        }
        .site-logo:hover {
            transform: scale(1.05);
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        .page-subtitle {
            font-size: 0.95rem;
            color: var(--text-muted);
            margin-bottom: 1.8rem;
        }

        /* Cartão de boas-vindas */
        .welcome-card {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(240, 220, 153, 0.25);
            border-radius: 14px;
            color: var(--gold);
            padding: 1.2rem 1.4rem;
            margin-bottom: 30px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.35);
        }
        .welcome-card p {
            margin: 0.3rem 0 0;
            font-size: 0.95rem;
            color: var(--text-muted);
        }

        /* Título da seção de módulos */
        .section-title {
            margin-top: 10px;
            margin-bottom: 12px;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: var(--text-muted);
        }

        /* Cards de navegação */
        .cards-grid {
            margin-top: 5px;
        }

        .card {
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(240, 220, 153, 0.25);
            border-radius: 14px;
            color: var(--gold);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }
        .card:hover {
            transform: translateY(-4px);
            background: rgba(255,255,255,0.10);
            box-shadow: 0 6px 16px rgba(0,0,0,0.45);
        }
        .card-body {
            padding: 1.1rem 1rem 1.15rem;
        }
        .card-title {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.3rem;
        }

        .card-text {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 0.8rem;
        }

        /* Botões principais */
        .btn-primary {
            background-color: var(--gold);
            border: none;
            color: #0a213b;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0.45rem 1.1rem;
            border-radius: 999px;
            transition: background 0.2s, transform 0.15s, box-shadow 0.15s;
        }
        .btn-primary:hover {
            background-color: var(--gold-soft);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.35);
        }

        /* Rodapé */
        .footer {
            margin-top: 40px;
            padding: 15px 0 5px;
            text-align: center;
            color: rgba(255,255,255,0.65);
            font-size: 0.85rem;
        }

        @media (max-width: 576px) {
            .main-container {
                padding-top: 80px;
            }
            .page-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>



    <!-- Topo: usuário + logout -->
    <div class="topbar">
        <?php if (!empty($_SESSION['nome'])): ?>
            <span class="user-chip">👤 <?= htmlspecialchars($_SESSION['nome']) ?></span>
        <?php endif; ?>
        <form action="logout.php" method="post">
            <button type="submit" class="btn-logout">Sair</button>
        </form>
    </div>

    <div class="container main-container">
        <div class="content-wrapper">

            <img src="luxEcclesiaeLogo.png" alt="Lux Ecclesiae" class="site-logo">

           
            <p class="page-subtitle">
                Sistema paroquial para organização de cadastros, agenda e movimentações da secretaria.
            </p>

            <div class="welcome-card">
                <h4 class="mb-1">Bem-vindo ao sistema paroquial <strong>Lux Ecclesiae</strong></h4>
                <p>Utilize os atalhos abaixo para acessar rapidamente os módulos principais.</p>
            </div>

            <div class="section-title">
                Módulos principais
            </div>

            <!-- Grade de Cards (responsiva) -->
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3 cards-grid">

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Cadastro de Fiéis</h5>
                            <p class="card-text">Registre informações dos fiéis e mantenha o histórico paroquial organizado.</p>
                            <a href="usuario-cadastrar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Cadastro de Sacerdotes</h5>
                            <p class="card-text">Gerencie dados dos sacerdotes atuantes na paróquia.</p>
                            <a href="padre-cadastrar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Cadastro de Funcionários</h5>
                            <p class="card-text">Registre funcionários e colaboradores da secretaria.</p>
                            <a href="funcionario-cadastrar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Listagem de Fiéis</h5>
                            <p class="card-text">Consulte rapidamente os fiéis cadastrados.</p>
                            <a href="usuario-listar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Listagem de Sacerdotes</h5>
                            <p class="card-text">Visualize e atualize a relação de sacerdotes.</p>
                            <a href="padre-listar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Listagem de Funcionários</h5>
                            <p class="card-text">Veja os dados dos funcionários registrados no sistema.</p>
                            <a href="funcionario-listar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Movimentações</h5>
                            <p class="card-text">Registre e acompanhe as movimentações financeiras paroquiais.</p>
                            <a href="movimentacoes.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Agendar Horário</h5>
                            <p class="card-text">Agende atendimentos, reuniões ou outros compromissos.</p>
                            <a href="agenda.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center h-100">
                        <div class="card-body">
                            <h5 class="card-title">Ver Horários</h5>
                            <p class="card-text">Consulte a agenda de horários já agendados.</p>
                            <a href="agenda-listar.php" class="btn btn-primary">Acessar</a>
                        </div>
                    </div>
                </div>

            </div>

            <div class="footer">
                <p>&copy; <?= date("Y"); ?> Lux Ecclesiae — Sistema Paroquial</p>
            </div>
        </div>
    </div>

</body>
</html>

<style>
  .navbar-lux {
    background: linear-gradient(90deg, #0a213b, #0e3b6e);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    padding: 0.6rem 1rem;
    position: sticky;
    top: 0;
    z-index: 1080;
    overflow: visible;
    /* evita clipping do dropdown */
  }

  .navbar-lux .brand-text {
    font-weight: 700;
    font-size: 1.25rem;
    color: #f0dc99;
    letter-spacing: .5px;
    user-select: none;
  }

  .navbar-lux .nav-link {
    color: #f5f5f5 !important;
    font-weight: 500;
    transition: color .25s, background .25s, transform .15s;
  }

  .navbar-lux .nav-link:hover,
  .navbar-lux .nav-link.active {
    color: #f0dc99 !important;
  }

  /* Ícone Home */
  .navbar-lux .nav-link .bi {
    font-size: 1.15rem;
    vertical-align: -1px;
  }

  /* Dropdown */
  .navbar-lux .dropdown-menu {
    background: #0e3b6e;
    border: none;
    border-radius: .5rem;
    padding: .4rem;
    z-index: 2000;
    /* assegura sobreposição */
  }

  .navbar-lux .dropdown-item {
    color: #fff;
    border-radius: .35rem;
  }

  .navbar-lux .dropdown-item:hover {
    background: rgba(240, 220, 153, .15);
    color: #f0dc99;
  }

  .navbar-lux .dropdown-divider {
    border-color: rgba(255, 255, 255, .15);
  }

  /* Toggler */
  .navbar-lux .navbar-toggler {
    border-color: #f0dc99;
  }

  .navbar-lux .navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='%23f0dc99' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28240,220,153,1%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
  }
</style>

<nav class="navbar navbar-expand-lg navbar-lux">
  <div class="container-fluid">

    <!-- Nome do site como TEXTO (não clica) -->
    <span class="brand-text d-flex align-items-center">
      <i class="bi bi-lamp me-2">Lux Ecclesiae</i>
      <a class="nav-link" href="principal.php" title="Início">
        <i class="bi bi-house-door"></i>
        <span class="d-lg-none ms-2">Início</span>
      </a>
    </span>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown"
      aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Alternar navegação">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNavDropdown">
      <ul class="navbar-nav align-items-lg-center">


        <!--CADASTROS-->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="menuListagem" role="button" data-bs-toggle="dropdown"
            aria-expanded="false"> CADASTRO
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="menuListagem">
            <li><a class="dropdown-item" href="funcionario-cadastrar.php">Cadastro de Funcionários</a></li>
            <li><a class="dropdown-item" href="usuario-cadastrar.php">Cadastro de Fiéis</a></li>
            <li><a class="dropdown-item" href="padre-cadastrar.php">Cadastro de Padres</a></li>
          </ul>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="menuListagem" role="button" data-bs-toggle="dropdown"
            aria-expanded="false">LISTAGEM
          </a>

          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="menuListagem">
            <li><a class="dropdown-item" href="funcionario-listar.php">Listagem de Funcionários</a></li>
            <li><a class="dropdown-item" href="usuario-listar.php">Listagem de Fiéis</a></li>
            <li><a class="dropdown-item" href="padre-listar.php">Listagem de Padres</a></li>
          </ul>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="menuListagem" role="button" data-bs-toggle="dropdown"
            aria-expanded="false">AGENDAMENTOS
          </a>

          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="menuListagem">
            <li><a class="dropdown-item" href="agenda.php">Marcar Horário</a></li>
            <li><a class="dropdown-item" href="agenda-listar.php">Ver Agenda</a></li>
            <li>
              <hr class="dropdown-divider">
            </li>
          </ul>
        </li>


        <li class="nav-item">
          <a class="nav-link" href="movimentacoes.php">FINANCEIRO</a>
        </li>

        <li class="nav-item ms-lg-4">
          <a class="nav-link" href="logout.php">SAIR</a>
        </li>




      </ul>
    </div>
  </div>
</nav>

<script>
  // Marca o item "ativo" com base na URL atual
  (function () {
    try {
      var here = location.pathname.split('/').pop() || 'principal.php';
      var links = document.querySelectorAll('.navbar-lux .nav-link[href]');
      links.forEach(function (a) {
        var page = a.getAttribute('href');
        if (page && page === here) a.classList.add('active');
      });
    } catch (e) { /* silencioso */ }
  })();
</script>
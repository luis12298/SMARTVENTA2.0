<!-- navbar.php -->
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" title="Colapsar sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <button type="button" class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title" id="pageTitle">Dashboard</h1>
    </div>

    <div class="topbar-right">
        <!-- Estado de caja -->
        <span id="statusCaja" class="status-chip"></span>

        <button type="button" id="btnCerrarCaja" style="display:none" onclick="irA('cerrar');" class="btn-flat btn-outline-red waves-effect waves-red">
            <i class="fa-solid fa-cash-register"></i>
            <span class="hide-on-small-only">Cerrar Caja</span>
        </button>

        <span class="topbar-time hide-on-small-only" id="topbarTime"></span>

        <!-- Perfil: dropdown de Materialize (se inicializa en footer.php) -->
        <a class="topbar-profile dropdown-trigger" href="#!" data-target="dropdownPerfil">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nombre'] ?? 'U', 0, 1)) ?>
            </div>
        </a>

        <ul id="dropdownPerfil" class="dropdown-content topbar-dropdown">
            <li class="dropdown-user-header" tabindex="-1">
                <strong><?= e($_SESSION['nombre'] ?? '') ?></strong>
                <small><?= e($_SESSION['rol'] ?? '') ?></small>
            </li>
            <li class="divider" tabindex="-1"></li>
            <li>
                <a href="#!" onclick="irAEditar('editar_perfil', <?= (int)($_SESSION['IdUsuario'] ?? 0) ?>)">
                    <i class="fas fa-user-cog"></i> Editar Perfil
                </a>
            </li>
            <li>
                <a class="item-danger" href="/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</header>
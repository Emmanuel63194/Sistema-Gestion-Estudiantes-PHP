<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-brand"> <span>Sistema Estudiantes</span></div>
    <ul class="nav-links">
        <li><a href="estudiantes.php" class="<?= $currentPage === 'estudiantes.php' ? 'active' : '' ?>">👨‍🎓 Estudiantes</a></li>
        <li><a href="materias.php"    class="<?= $currentPage === 'materias.php'    ? 'active' : '' ?>">📚 Materias</a></li>
        <li><a href="carreras.php"    class="<?= $currentPage === 'carreras.php'    ? 'active' : '' ?>">🎓 Carreras</a></li>
    </ul>
    <div class="nav-user">
        <a href="logout.php" class="btn btn-sm btn-danger">Salir</a>
    </div>
</nav>
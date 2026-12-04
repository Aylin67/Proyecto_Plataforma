<?php
// admin/includes/sesion.php - Control de autenticación y sesiones del panel administrativo

require_once __DIR__ . '/../../api/security.php';
iniciarSesionSegura();

function verificarAutenticacion() {
    if (empty($_SESSION['admin_autenticado']) || $_SESSION['admin_autenticado'] !== true) {
        header('Location: login.php');
        exit;
    }
}

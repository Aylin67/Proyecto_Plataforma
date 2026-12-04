<?php
// api/config.example.php
// Copia este archivo como api/config.php y coloca las credenciales reales.
// api/config.php está ignorado en .gitignore para no exponer contraseñas ni tokens en Git.
// Tras importar schema.sql, crea o restablece el usuario con: php api\crear_admin.php admin

return [
    'db_host'    => '127.0.0.1;port=3307', // Usa el host y puerto configurados en tu servidor MySQL.
    'db_name'    => 'gesmujer_sigd2',
    'db_user'    => 'usuario_bd_servidor',
    'db_pass'      => 'CAMBIAR_CONTRASENA_SEGURA_BD',
    'sync_token'   => 'CAMBIAR_TOKEN_LARGO_ALEATORIO_PARA_CISGES',
    'recovery_key' => 'CAMBIAR_CLAVE_MAESTRA_RECUPERACION_SOLO_SERVIDOR',
];

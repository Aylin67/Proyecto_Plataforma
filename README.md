`````markdown
# Plataforma Web de Transparencia e Indicadores Públicos — GESMujer

## Acerca del sistema

La Plataforma de Transparencia e Indicadores Públicos de GESMujer es un sitio web que publica información social e institucional de forma clara y accesible para la ciudadanía. Cuenta con un panel administrativo privado para capturar, actualizar y resguardar los datos.

El sistema está diseñado para mejorar la transparencia, facilitar el acceso a la información y apoyar la toma de decisiones.

La plataforma permite:

- Consulta pública de indicadores mediante gráficas, tarjetas y un mapa de México
- Gestión de usuarios administradores
- Captura y actualización de datos por categoría
- Seguimiento mensual y anual de indicadores institucionales
- Seguridad de acceso con verificación en dos pasos por correo
- Interfaz responsiva

## Características

### Vista pública
- Indicadores por categoría: salud, educación, vivienda, ingreso, lenguas, violencia, ciberacoso y fuentes
- Mapa interactivo de México por estados
- Gráficas interactivas con consulta por mes y por año

### Indicadores institucionales
- Usuarias atendidas
- Atención psicológica
- Juicios y asesoría legal
- Feminicidios
- Talleres
- Proyectos

### Panel administrativo
- Inicio de sesión seguro
- Alta, baja y activación de usuarios
- Captura y edición de datos de cada categoría
- Restauración de la versión anterior de los datos
- Foto de perfil y logo personalizable del login
- Historial de eventos de seguridad

### Seguridad
- Verificación en dos pasos por correo electrónico
- Dispositivos de confianza, revocables por el administrador
- Protección contra ataques CSRF
- Límite de intentos fallidos con bloqueo temporal
- Bloqueo de bots y rastreadores automatizados
- Recuperación de contraseña por correo

## Tecnologías utilizadas

**Backend**
- PHP 8+
- MySQL / MariaDB

**Frontend**
- HTML5, CSS3 y JavaScript
- Bootstrap 5
- Chart.js (gráficas)
- Leaflet (mapa)
- Font Awesome (iconos)

**Herramientas**
- Apache (XAMPP en local)
- Git y GitHub

## Estructura del proyecto

```
Plataforma/
├── index.php        # Página principal: vista pública y panel administrativo
├── login.php        # Inicio de sesión del administrador
├── .htaccess        # Reglas de seguridad de Apache
├── .gitignore       # Archivos excluidos de Git
├── robots.txt       # Reglas para buscadores y bots
│
├── api/             # Backend en PHP
│   ├── config.php                       # Credenciales (solo en la carpeta comprimida)
│   ├── conexion.php                     # Conexión a la base de datos
│   ├── security.php                     # Sesiones, CSRF, 2FA, dispositivos y correos
│   ├── admin_auth.php                   # Login, usuarios, perfil y datos de categorías
│   ├── indicadores_institucionales.php  # Indicadores institucionales
│   └── crear_admin.php                  # Creación del administrador (solo consola)
│
└── assets/          # Archivos estáticos
    ├── css/
    │   ├── estilos.css                  # Estilos del sitio
    │   └── login.css                    # Estilos del login
    ├── img/                             # Logos, emblema, borde y patrón decorativo
    └── js/
        ├── tarjetas.js                  # Tarjetas y gráficas por categoría
        ├── admin_datos.js               # Panel administrativo
        ├── institucionales.js           # Gráficas y captura de indicadores institucionales
        ├── login.js                     # Lógica del inicio de sesión
        ├── mexico_estados.js / .json    # Datos del mapa de México
        └── principal.js                 # Scripts complementarios
```


## Instalación en local (XAMPP)

**Requisitos:** XAMPP con PHP 8 o superior, y conexión a internet para cargar las librerías.

**1. Copiar el proyecto**

Descomprimir la carpeta y colocarla en:
```
C:\xampp\htdocs\Plataforma
```
La carpeta ya incluye `api/config.php`; no es necesario crearlo.

**2. Iniciar servicios**

Abrir XAMPP e iniciar **Apache** y **MySQL**.

**3. Crear la base de datos**

- Entrar a `http://localhost/phpmyadmin`
- Crear la base `gesmujer_sigd2` con cotejamiento `utf8mb4_general_ci`
- Importar el archivo `.sql` incluido en la entrega

**4. Crear el administrador**

Desde la terminal, dentro de la carpeta del proyecto:
```bash
C:\xampp\php\php.exe api\crear_admin.php admin correo@ejemplo.com "Nombre Completo"
```

## Uso del sistema

**Sitio público**

Abrir en el navegador: `http://localhost/Plataforma/`

**Panel administrativo**

1. Ir a `http://localhost/Plataforma/login.php`
2. Iniciar sesión con el usuario administrador creado
3. Ingresar el código de verificación enviado al correo
4. Capturar o actualizar los indicadores y guardar los cambios



## Seguridad de la información

Los archivos `api/config.php` y `.sql` no se suben a Git (están en `.gitignore`). Se entregan únicamente en la carpeta comprimida.

## Créditos

Desarrollado por **IACL**.

 Plataforma Web de Transparencia e Indicadores Públicos para GESMujer

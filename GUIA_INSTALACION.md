# Guía de Instalación Local - Sistema FORALV

Esta guía detalla los pasos necesarios para poner en marcha el sistema en un entorno local utilizando **XAMPP** en Windows.

## 1. Requisitos Previos
*   **XAMPP** instalado (Recomendado PHP 8.1 o superior).
*   Extensiones de PHP habilitadas en `php.ini`:
    *   `extension=pdo_mysql`
    *   `extension=gd` (para procesamiento de imágenes si es necesario)
    *   `extension=zip` (obligatorio para plantillas Word .docx)
    *   `extension=mbstring`

## 2. Preparación de Archivos
1.  Copie la carpeta del proyecto `foralv` dentro del directorio `htdocs` de su instalación de XAMPP (usualmente `C:\xampp\htdocs\foralv`).
2.  Asegúrese de que las carpetas de almacenamiento tengan permisos de escritura. El sistema intentará crearlas automáticamente si no existen:
    *   `storage/documentos`
    *   `storage/temp`
    *   `storage/logs`

## 3. Configuración de la Base de Datos
1.  Abra el panel de control de XAMPP e inicie los módulos **Apache** y **MySQL**.
2.  Acceda a **phpMyAdmin** (`http://localhost/phpmyadmin`).
3.  Cree una nueva base de datos llamada: `foralv_db`.
4.  Seleccione la base de datos `foralv_db`, vaya a la pestaña **Importar**.
5.  Seleccione y ejecute los archivos SQL en este orden (ubicados en la carpeta `database/`):
    1.  `migrations.sql` (Crea las tablas base).
    2.  `migration_admin_features.sql` (Agrega funciones de administrador y segunda clave).
    3.  `migration_caja.sql` (Agrega el módulo de caja).
    4.  `migration_stock.sql` (Agrega control de inventario).
    5.  `seeds.sql` (Carga datos iniciales y el usuario admin).

## 4. Archivos de Configuración
Verifique que los siguientes archivos tengan los datos correctos para su entorno local:

### A. Base de Datos (`config/database.php`)
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'foralv_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Dejar vacío si no tiene contraseña en MySQL
```

### B. Aplicación (`config/app.php`)
```php
// Si la carpeta se llama 'foralv', la URL debe ser:
define('APP_URL', 'http://localhost/foralv');
```

## 5. Dependencias y Librerías
El proyecto ya incluye la carpeta `vendor/` con las librerías necesarias (PHPOffice, TCPDF, FPDI). Si necesita actualizarlas o faltan, debe tener instalado **Composer** y ejecutar en la raíz del proyecto:
```bash
composer install
```

## 6. Acceso al Sistema
Una vez configurado, acceda desde su navegador a:
`http://localhost/foralv`

### Credenciales de Acceso (Admin Principal):
*   **Usuario/Email**: `admin@foralv.co`
*   **Contraseña Principal**: la definida al crear el usuario (no se documenta aquí por seguridad)
*   **Segunda Clave (para eliminar)**: configúrala desde `/usuarios/segunda-clave` tras el primer login

## 7. Notas sobre Generación de Documentos
*   **ADJUNTOS.pdf**: El archivo ubicado en `docus/ADJUNTOS.pdf` se fusionará automáticamente con las Cuentas de Cobro. Asegúrese de que este archivo sea **Versión PDF 1.4** para máxima compatibilidad.
*   **Plantillas DOCX**: No cambie el nombre de los archivos dentro de la carpeta `docus/` ya que el sistema los busca por sus nombres originales (`CUENTA DE COBRO.docx`, `PAGARE.docx`, etc.).

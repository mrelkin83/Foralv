# FORALV - Sistema de Gestión de Alquiler de Maquinaria

Sistema web completo para la gestión de alquiler de maquinaria y herramientas de construcción, con generación automática de documentos legales en PDF.

## 🚀 Características Principales

- ✅ **Gestión de Clientes** con codeudor solidario
- ✅ **Catálogo de Equipos** con precios configurables
- ✅ **Contratos de Arrendamiento** con items dinámicos
- ✅ **Cuentas de Cobro** con generación de PDF fusionado
- ✅ **Generación de Documentos** legales (Contratos, Pagarés, Actas, etc.)
- ✅ **Dashboard** con métricas en tiempo real
- ✅ **Autenticación** y control de acceso por roles
- ✅ **Diseño responsive** con TailwindCSS

## 📋 Requisitos del Servidor

### Software Necesario
```
- PHP 8.0 o superior
- MySQL 8.0 o superior
- Apache con mod_rewrite habilitado
- Composer (gestor de dependencias PHP)
```

### Extensiones PHP Requeridas
```
- pdo_mysql
- mbstring
- fileinfo
- gd
```

## 🔧 Instalación

### 1. Clonar o Descargar el Proyecto

Coloca la carpeta `foralv` en el directorio raíz de tu servidor web:
- **XAMPP**: `C:\xampp\htdocs\foralv`
- **Laragon**: `C:\laragon\www\foralv`
- **WAMP**: `C:\wamp64\www\foralv`

### 2. Instalar Dependencias con Composer

Abre una terminal en la raíz del proyecto y ejecuta:

```bash
cd C:\ruta\a\foralv
composer install
```

Esto instalará automáticamente:
- `tecnickcom/tcpdf` - Para generar PDFs
- `setasign/fpdi` - Para fusionar PDFs (100% PHP, sin Python)
- `phpoffice/phpword` - Para manipular documentos Word

### 3. Configurar la Base de Datos

#### a) Crear la Base de Datos

1. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Crea una nueva base de datos llamada `foralv_db`
3. Importa el archivo `database/migrations.sql`
4. Importa el archivo `database/seeds.sql` (datos iniciales)

#### b) Configurar Credenciales

Edita el archivo `config/database.php` con tus credenciales:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'foralv_db');
define('DB_USER', 'root');        // Tu usuario MySQL
define('DB_PASS', '');            // Tu contraseña MySQL
```

### 4. Configurar la URL Base

Edita el archivo `config/app.php`:

```php
// Si el proyecto está en la raíz: http://localhost
define('APP_URL', 'http://localhost');

// Si está en una subcarpeta: http://localhost/foralv
define('APP_URL', 'http://localhost/foralv');
```

### 5. Ajustar .htaccess (si es necesario)

Si instalaste en una subcarpeta, edita `.htaccess`:

```apache
# Si está en http://localhost/foralv/
RewriteBase /foralv/

# Si está en la raíz http://localhost/
RewriteBase /
```

### 6. Configurar Permisos de Escritura

Asegúrate de que las carpetas de `storage/` tengan permisos de escritura:

```bash
# En Windows (cmd como administrador)
icacls storage /grant Everyone:(OI)(CI)F /T

# En Linux/Mac
chmod -R 775 storage
```

## 🎯 Primer Acceso

### Credenciales por Defecto

Accede al sistema en: `http://localhost/foralv` (o la URL que configuraste)

**Usuario Administrador:**
- Email: `admin@foralv.co`

**Usuario Operador:**
- Email: `yosbelyssanguino209@gmail.com`

Cada usuario usa la contraseña individual que le hayas asignado (no reutilices la misma contraseña entre usuarios).

> ⚠️ **IMPORTANTE**: Cambia estas contraseñas después del primer acceso.

## 📂 Estructura del Proyecto

```
foralv/
├── index.php                  # Punto de entrada
├── .htaccess                  # Configuración de Apache
├── composer.json              # Dependencias
├── config/                    # Configuración
│   ├── app.php
│   └── database.php
├── core/                      # Núcleo del sistema
│   ├── Auth.php
│   ├── BaseController.php
│   ├── BaseModel.php
│   ├── Database.php
│   └── Router.php
├── modules/                   # Módulos funcionales
│   ├── auth/
│   ├── dashboard/
│   ├── clientes/
│   ├── equipos/
│   ├── contratos/
│   ├── cuentas_cobro/
│   └── documentos/
├── views/
│   └── layout/               # Layout principal
├── database/
│   ├── migrations.sql        # Schema de BD
│   └── seeds.sql             # Datos iniciales
├── docus/                    # Plantillas de documentos
│   ├── ADJUNTOS.pdf
│   └── *.docx
└── storage/                  # Archivos generados
    ├── documentos/
    ├── temp/
    └── logs/
```

## 🔐 Seguridad

### Cambiar Contraseñas

Para generar un nuevo hash de contraseña en PHP:

```php
<?php
echo password_hash('tu_nueva_contraseña', PASSWORD_DEFAULT);
?>
```

Luego actualiza en la base de datos:

```sql
UPDATE usuarios
SET password = '$2y$10$...' -- el hash generado
WHERE email = 'admin@foralv.co';
```

### Producción

Antes de poner en producción:

1. **Desactivar modo debug** en `config/app.php`:
   ```php
   define('APP_DEBUG', false);
   ```

2. **Ocultar errores** en `index.php`:
   ```php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```

3. **Usar HTTPS**: Descomentar las líneas en `.htaccess`

## 📄 Generación de PDFs

### Cuentas de Cobro

El sistema genera cuentas de cobro en PDF que se fusionan automáticamente con `docus/ADJUNTOS.pdf`:

1. Crear cuenta de cobro desde el módulo
2. Agregar items con fechas y valores
3. Clic en "Generar PDF"
4. Se abre en el navegador listo para imprimir o guardar

**Proceso técnico:**
- Se genera el PDF de la cuenta con **TCPDF**
- Se fusiona con `ADJUNTOS.pdf` usando **FPDI** (100% PHP)
- Se sirve al navegador con `Content-Disposition: inline`
- El usuario puede imprimir (Ctrl+P) o guardar (Ctrl+S)

### Otros Documentos

Para contratos, pagarés, actas y cartas de instrucciones:

1. Coloca las plantillas `.docx` en la carpeta `docus/`
2. El sistema reemplaza variables como `{{CONTRATO_NUMERO}}`, `{{CLIENTE_NOMBRE}}`, etc.
3. Se genera el documento con **PHPWord**

## 🛠️ Solución de Problemas

### Error: "No se pudo conectar a la base de datos"
- Verifica credenciales en `config/database.php`
- Asegúrate de que MySQL esté corriendo
- Verifica que la base de datos `foralv_db` exista

### Error 404 en todas las rutas
- Verifica que `mod_rewrite` esté habilitado en Apache
- Revisa `RewriteBase` en `.htaccess`
- Verifica `APP_URL` en `config/app.php`

### Error: "Class not found"
- Ejecuta `composer install`
- Verifica permisos de la carpeta `vendor/`

### PDFs no se generan
- Verifica permisos de escritura en `storage/documentos/`
- Revisa logs en `storage/logs/`
- Asegúrate de que Composer instaló TCPDF y FPDI

## 📞 Soporte

Para reportar problemas o solicitar mejoras, contacta al desarrollador del sistema.

## 📜 Licencia

Sistema propietario desarrollado para **FORALV**.

---

**Desarrollado por:** Claude Code
**Versión:** 1.0
**Fecha:** 2026

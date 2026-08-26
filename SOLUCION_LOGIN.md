# 🔐 SOLUCIÓN: Error "Credenciales incorrectas"

## ❌ Problema

Al intentar hacer login con las credenciales del administrador principal

Aparece el error: **"Credenciales incorrectas. Por favor intente nuevamente."**

## 🔍 Causa

El hash de contraseña que se insertó en la base de datos con `seeds.sql` no es un hash bcrypt válido generado con `password_hash()` de PHP, por lo que `password_verify()` falla al verificarlo.

## ✅ Solución (2 opciones)

### **OPCIÓN A: Usar el generador automático (RECOMENDADO)**

1. **Abre en tu navegador:**
   ```
   http://localhost/foralv/generate_hash.php
   ```

2. **La página te mostrará:**
   - El hash correcto generado para la contraseña que definas
   - El código SQL listo para copiar y pegar

3. **Copia el código SQL** que aparece en la página

4. **Abre phpMyAdmin** → Pestaña **SQL**

5. **Pega y ejecuta** el código SQL copiado

6. **Intenta hacer login nuevamente** con el email y la contraseña que hayas definido.

7. **Elimina el archivo** `generate_hash.php` por seguridad

---

### **OPCIÓN B: Ejecutar SQL directo en phpMyAdmin**

Si prefieres hacerlo manualmente sin el generador:

1. **Abre phpMyAdmin**

2. **Selecciona la base de datos** `foralv_db`

3. **Ve a la pestaña SQL**

4. **Copia y pega este código** y ejecútalo:

```sql
-- Ejecuta este comando PHP en tu terminal o servidor para generar el hash:
-- php -r "echo password_hash('TU_CONTRASEÑA', PASSWORD_DEFAULT);"

-- Luego actualiza con el hash generado:
UPDATE usuarios
SET password = '$2y$10$TU_HASH_GENERADO_AQUI'
WHERE email = 'admin@foralv.co';

UPDATE usuarios
SET password = '$2y$10$TU_HASH_GENERADO_AQUI'
WHERE email = 'yosbelyssanguino209@gmail.com';
```

**NOTA:** Reemplaza `$2y$10$TU_HASH_GENERADO_AQUI` con el hash real generado por PHP.

---

## 📋 Verificación

Después de ejecutar el SQL, verifica que los usuarios existen:

```sql
SELECT id, nombre, email, rol, activo
FROM usuarios
ORDER BY id;
```

Deberías ver:

| id | nombre                | email                             | rol      | activo |
|----|-----------------------|-----------------------------------|----------|--------|
| 1  | Administrador FORALV  | admin@foralv.co                   | admin    | 1      |
| 2  | Yosbelys González     | yosbelyssanguino209@gmail.com     | operador | 1      |

---

## 🎯 Credenciales de Acceso

Una vez solucionado, cada usuario inicia sesión con su email y la contraseña que le hayas asignado individualmente (nunca reutilices la misma contraseña para varios usuarios).

### **Usuario Administrador:**
- **Email:** `admin@foralv.co`
- **Rol:** Administrador (acceso completo)

### **Usuario Operador:**
- **Email:** `yosbelyssanguino209@gmail.com`
- **Rol:** Operador

---

## 🔒 Cambiar Contraseña (Recomendado)

Por seguridad, después del primer login cambia la contraseña siguiendo estos pasos:

1. Genera un nuevo hash:
   ```php
   php -r "echo password_hash('TU_NUEVA_CONTRASEÑA', PASSWORD_DEFAULT);"
   ```

2. Actualiza en la BD:
   ```sql
   UPDATE usuarios
   SET password = 'HASH_GENERADO'
   WHERE email = 'admin@foralv.co';
   ```

---

## 📞 Archivos Relacionados

- `C:\FORALV\generate_hash.php` - Generador de hash (navegador)
- `C:\FORALV\database\fix_passwords.sql` - Script SQL de referencia
- `C:\FORALV\modules\auth\AuthController.php` - Controlador de autenticación

---

## ⚠️ Notas Importantes

1. **Elimina `generate_hash.php`** después de usarlo (archivo temporal de seguridad)
2. **No compartas** las contraseñas en producción
3. Los hashes bcrypt son **únicos cada vez** que se generan (es normal)
4. El sistema usa `password_verify()` que funciona con cualquier hash bcrypt válido

---

**Sistema FORALV v1.1**
**Soporte de Autenticación**
**Marzo 2026**

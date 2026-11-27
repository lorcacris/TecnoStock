# Sistema de Inventario TecnoStock

Aplicación web desarrollada para centralizar y gestionar el catálogo de productos, categorías, usuarios y el control de existencias (entradas y salidas) del emprendimiento **TecnoStock**.

## 🚀 Tecnologías Utilizadas
* **Servidor Local:** XAMPP (Apache y MySQL).
* **Base de Datos:** MySQL + phpMyAdmin (Relacional, con normalización, claves primarias y foráneas).
* **Backend:** PHP 8 con **PDO** (Consultas preparadas para evitar inyección SQL).
* **Frontend:** HTML5, CSS y **Bootstrap 5.3.3** (Interfaz responsiva y moderna)[cite: 1, 15].
* **Validaciones:** JavaScript (validación inmediata en cliente) + PHP (validación estricta en servidor)[cite: 1, 15].
* **Versionamiento:** GitHub.

---

## 👥 Actores y Alcance
* **Encargado de inventario:** Único rol del sistema. Administra el inicio de sesión, el registro, la consulta, la modificación de atributos, la desactivación de productos (borrado lógico mediante estado) y el control de entradas/salidas de existencias.

---

## ⚙️ Instrucciones de Instalación y Ejecución
1. Instale e inicie los servicios **Apache** y **MySQL** desde el panel de control de **XAMPP**[cite: 5].
2. Copie la carpeta del proyecto **`tecnostock`** dentro del directorio raíz de su servidor local: `C:\xampp\htdocs\tecnostock\`[cite: 5].
3. Abra **phpMyAdmin** en el navegador (`http://localhost/phpmyadmin`), cree una base de datos llamada **`tecnostock`** e importe el archivo de respaldo incluido (`tecnostock.sql`)[cite: 1, 5, 6].
4. Abra su navegador web e ingrese a la ruta:
   `http://localhost/tecnostock/login.php`[cite: 5]
5. **Credenciales de acceso inicial:**
   * **Correo:** `admin@tecnostock.cl`[cite: 1]
   * **Clave:** `123456`[cite: 1]

---

## 📋 Reglas de Negocio Implementadas
* El código del producto es único e irrepetible (`UNIQUE`)[cite: 1, 6].
* Los precios y las cantidades de stock no aceptan valores negativos (`CHECK` en base de datos y validaciones en JS/PHP).
* Todo movimiento registra obligatoriamente fecha y hora, tipo (`ENTRADA` o `SALIDA`), cantidad, producto asociado y usuario responsable[cite: 1].
* Una salida de inventario **no puede dejar el stock actual bajo cero** (controlado mediante transacciones PDO y `FOR UPDATE`)[cite: 1].
* Los productos con movimientos o historial **no se eliminan físicamente**, sino que se desactivan cambiando su estado lógico (`estado = 0`)[cite: 1, 12].
* El stock se actualiza automáticamente de forma atómica tras cada entrada o salida válida[cite: 1].
* Alerta visual automática en color amarillo/rojo en el listado cuando el `stock_actual` es menor que el `stock_minimo`[cite: 1].
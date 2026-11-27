# Casos de Prueba - Sistema TecnoStock

| Caso de Prueba | Descripción / Acción | Datos de Prueba | Resultado Esperado | Estado |
| :--- | :--- | :--- | :--- | :--- |
| **CP-01** | Inicio de sesión válido | Correo: `admin@tecnostock.cl`<br>Clave: `123456`[cite: 1] | El sistema autentica al usuario y redirige correctamente al listado principal. | **Éxito** |
| **CP-02** | Registro correcto de producto | Código: `TEC-999`<br>Nombre: `Teclado Mecánico`<br>Precio: `29990`<br>Stock: `10` / Mín: `2` | Se guarda el producto en la base de datos y aparece listado correctamente[cite: 1, 12]. | **Éxito** |
| **CP-03** | Validación de código duplicado | Intentar registrar nuevamente el código `TEC-999`[cite: 1, 12] | El sistema bloquea la inserción y muestra el mensaje: *"El código ya existe"*[cite: 10, 12]. | **Éxito** |
| **CP-04** | Validación de precios/stock negativos | Ingresar precio `-5000` o stock `-2`[cite: 1, 12] | El navegador (JS/HTML5) y PHP rechazan el valor y bloquean el envío del formulario[cite: 1, 8, 12, 19]. | **Éxito** |
| **CP-05** | Alerta visual de stock bajo | Producto con `stock_actual = 3` y `stock_minimo = 5`[cite: 1, 12] | La fila se destaca visualmente con una alerta y muestra la etiqueta **Stock bajo**[cite: 1, 11, 12]. | **Éxito** |
| **CP-06** | Restricción de salida sin stock | Intentar registrar una **SALIDA** de `50` unidades de un producto que solo tiene `10` de stock | La transacción PDO se revierte (`rollBack`) y muestra el mensaje de stock insuficiente. | **Éxito** |
| **CP-07** | Desactivación lógica (Sin borrar) | Hacer clic en el botón **Desactivar** de un producto en el listado[cite: 1, 12] | El registro cambia su estado a `0` (Desactivado) en la BD sin eliminarse físicamente[cite: 1, 12]. | **Éxito** |
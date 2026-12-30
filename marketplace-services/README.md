# Marketplace Services

Plataforma que conecta clientes con técnicos a domicilio (electricistas, gasistas, plomeros, pintores y cerrajeros). Proyecto escolar en equipo de 7.º año, E.E.S.T. N.° 5 (Lanús), presentado en la Expotécnica.

**Mi parte: back end.**

## Funciones
- Registro e inicio de sesión de clientes y técnicos
- Pedidos con fotos, seguimiento por etapas y notificaciones
- Calificaciones entre cliente y técnico

## Tecnologías
PHP (PDO), MySQL, JavaScript, Bootstrap. El proyecto incluye una app Android (Java, SQLite) cuyo código no está en este repositorio.

## Capturas
![Inicio](capturas/web-inicio.png)
![Pedir un técnico](capturas/web-pedir-tecnico.png)
![Pedidos del técnico](capturas/web-pedidos-tecnico.png)
![Seguimiento](capturas/web-seguimiento.png)
![Perfil](capturas/web-perfil.png)

<img src="capturas/app-pedidos.jpg" width="250"> <img src="capturas/app-perfil.jpg" width="250">

## Cómo ejecutarlo
1. Copiar esta carpeta a `htdocs` de XAMPP con el nombre `marketplace`.
2. Crear la base `marketplace` e importar `sql/marketplace.sql`.
3. Abrir `http://localhost/marketplace`.

Usuarios de prueba (ficticios): `sofia.ramirez@example.com` / `Cliente123` y `jorge.suarez@example.com` / `Tecnico123`.

## Mejoras pendientes
Es un proyecto educativo, no apto para producción: la recuperación de contraseña necesita verificación por correo y conviene usar `password_hash()`.

# DataMaster 3.0 — Clínica Veterinaria "Mundo Animal"

Rama de despliegue en Vercel (Container Runtime). El contenedor incluye PHP 8.3 y MariaDB:
al construir la imagen se crea la base de datos `clinica_veterinaria` con los datos de prueba,
y al arrancar se inicia MariaDB y el servidor de PHP.

- `vet_v1/` — código fuente del sistema (PHP MVC).
- `Dockerfile`, `seed.sh`, `start.sh`, `router.php`, `prepend.php`, `php.ini` — configuración del contenedor.

Usuario de prueba: `admin` / `admin123`.

Nota: es una demostración. Los cambios que se hagan en la base de datos se reinician cuando Vercel apaga la instancia por inactividad.

Ingeniería de Software II · UNIFRANZ · 2026

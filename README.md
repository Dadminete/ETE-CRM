# ETE CRM

CRM experimental de **Empresa Tecnológica del Este (ETE)**, proveedor de
servicios de internet. Este proyecto está separado del CRM actual.

## Stack

- Laravel 13, Fortify e Inertia 3
- React 19, TypeScript, Tailwind CSS y componentes shadcn/ui
- PostgreSQL en una base de desarrollo independiente

## Requisitos

- PHP 8.3 o posterior y Composer
- Node.js y npm
- PostgreSQL

## Preparación local

1. Crea una base de datos de desarrollo independiente, por ejemplo `ete_crm_dev`.
2. Copia `.env.example` a `.env` y configura ahí la conexión a esa base, sin usar
   credenciales ni datos de producción.
3. Instala dependencias y genera la clave de la aplicación. En PowerShell,
   Composer puede invocarse como PHAR si el comando `composer` no está en PATH:

    ```powershell
    php "$env:LOCALAPPDATA\Programs\Composer\composer.phar" install
    npm install
    php artisan key:generate
    php artisan migrate --seed
    ```

4. En una terminal ejecuta `npm run dev` y en otra `php artisan serve`.
5. Abre <http://localhost:8000>.

## Inicio de sesión

El acceso se hace con **usuario y contraseña**. El email sigue siendo obligatorio
y único en cada cuenta para recuperación y notificaciones; no es el identificador
de inicio de sesión. Los nombres de usuario se guardan en minúsculas y no
distinguen entre mayúsculas y minúsculas al entrar. El registro público está deshabilitado. En la primera ejecución, abre
<http://127.0.0.1:8000/setup> desde el mismo equipo que ejecuta Laravel para
crear el primer administrador. Esta pantalla está disponible solo mientras no
haya usuarios y se bloquea después de crear la cuenta. El correo se marca como
verificado porque el formulario exige confirmar que tienes acceso a él.

Después de iniciar sesión, los administradores pueden crear cuentas y asignarles
roles desde **Administración → Usuarios**. También se pueden crear cuentas desde
la consola:

```sh
php artisan ete:user:create
```

El comando oculta la contraseña, valida que tenga al menos 12 caracteres y pide
confirmar que la persona controla el email. La primera cuenta recibe el rol de
Administrador; las siguientes quedan sin rol hasta que se les asigne uno.

Para entregar enlaces de recuperación, configura las variables `MAIL_*` en
`.env`; el valor predeterminado de desarrollo registra los correos en logs en
lugar de enviarlos.

La pantalla de acceso usa la identidad de ETE y presenta la administración de
clientes, facturación y servicios de internet como contexto del CRM. No hay
usuarios ni contraseñas de demostración incluidos.

## Importación de información

Las migraciones crean las tablas vacías `clientes`, `facturas_clientes` y
`pagos_clientes` siguiendo la estructura de `../Info/schema.prisma`. No se
importan filas de los archivos SQL, que pueden contener datos personales y de
pagos. Cualquier importación futura debe validarse y ejecutarse con copias
anonimizadas.

## Supabase

El proyecto Supabase `crm` es una base PostgreSQL independiente, en la región
East US (North Virginia). Laravel usa una conexión PostgreSQL privada desde el
servidor; no se necesita la Data API de Supabase para el frontend.

Configura las variables `DB_*` y `DB_SSLMODE=require` en el `.env` local usando
los datos de conexión de Supabase. Nunca pegues la contraseña en el chat ni la
incluyas en el frontend o en el repositorio. Después ejecuta:

```powershell
php artisan migrate --seed
```

La siembra crea los roles Administrador, Operador y Solo lectura con permisos
iniciales. Row Level Security está habilitado para las tablas nuevas y el acceso
por Data API y las concesiones automáticas están deshabilitados. Las reglas de
autorización de cada módulo deben aplicarse en sus rutas y políticas al
implementarlos.

## MikroTik

La aplicación todavía no aplica cambios en routers. La integración deberá
empezar con consultas de solo lectura y utilizar una red privada o VPN,
credenciales limitadas y auditoría antes de habilitar suspensiones o
reconexiones.

## Licencia del starter kit

Esta aplicación parte del [starter kit oficial React de Laravel](https://github.com/laravel/react-starter-kit),
publicado bajo licencia MIT.

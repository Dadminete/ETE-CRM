# ETE CRM

CRM experimental de **Empresa Tecnológica del Este (ETE)**, proveedor de
servicios de internet. Este proyecto está separado del CRM actual.

## Stack

- Laravel 13, Fortify e Inertia 3
- React 19, TypeScript, Tailwind CSS y componentes shadcn/ui
- PostgreSQL en una base de desarrollo independiente

## Requisitos

- PHP 8.4 o posterior y Composer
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

4. Ejecuta `composer dev` y déjalo corriendo mientras desarrollas. Este
   comando inicia Laravel y Vite juntos; Vite aplica los cambios del frontend
   automáticamente sin tener que ejecutar `npm run build` después de cada
   edición. No inicies `php artisan serve` por separado para este flujo.
5. Abre <http://localhost:8000>.

## Integración continua

GitHub Actions ejecuta las verificaciones en cada push, pull request y también
se puede iniciar manualmente desde la pestaña **Actions**. El flujo comprueba
formato y lint de PHP y frontend, análisis estático PHPStan, tipos TypeScript,
pruebas Laravel y el build de frontend. CI usa SQLite en memoria; no necesita ni
debe recibir credenciales de Supabase.

## Inicio de sesión

El acceso se hace con **usuario o correo y contraseña**. El email sigue siendo
obligatorio y único en cada cuenta para recuperación y notificaciones. Los nombres de usuario se guardan en minúsculas y no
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

Para entregar enlaces de recuperación y verificaciones de correo, configura las
variables `MAIL_*` en `.env`. Para Gmail usa una contraseña de aplicación de
Google, nunca la contraseña normal:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=empresatecnologicadeleste@gmail.com
MAIL_PASSWORD=<contraseña-de-aplicación>
MAIL_FROM_ADDRESS=empresatecnologicadeleste@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

La contraseña debe existir solo en el entorno del servidor o en los secretos
de Vercel; no se debe guardar en Git.

La pantalla de acceso usa la identidad de ETE y presenta la administración de
clientes, facturación y servicios de internet como contexto del CRM. No hay
usuarios ni contraseñas de demostración incluidos.

## Importación de información

Las migraciones crean las tablas vacías `clientes`, `facturas_clientes` y
`pagos_clientes` siguiendo la estructura de `../Info/schema.prisma`. No se
importan filas de los archivos SQL, que pueden contener datos personales y de
pagos. Cualquier importación futura debe validarse y ejecutarse con copias
anonimizadas.

## Contabilidad, facturación y tesorería

Los módulos de facturación de servicios, ventas de papelería, gastos y
traspasos utilizan un único libro contable. Cada operación confirmada crea un
asiento balanceado y una transacción financiera vinculada a una caja o cuenta
bancaria. Los saldos visibles de tesorería se calculan desde esos movimientos,
no desde valores editables manualmente.

- Las facturas generan cuentas por cobrar, ingresos e ITBIS por pagar.
- Los pagos aplican el saldo de la factura y afectan la caja o banco elegido.
- Las ventas de papelería descuentan inventario y registran ingreso, ITBIS y
  costo de ventas.
- Los ingresos manuales y gastos pueden registrarse en caja o banco, con
  categorías financieras independientes y una cuenta contable seleccionada.
- Un gasto se puede dividir entre dos cuentas financieras; cada parte genera su
  propio movimiento y el asiento conserva el monto total.
- Editar o anular un ingreso o gasto genera asientos de reversa; el movimiento
  anterior se conserva para auditoría y no distorsiona el saldo.
- Los traspasos mueven fondos entre cuentas sin afectar ingresos ni gastos.
- Cada institución bancaria puede agrupar cuentas de ahorro, digitales y
  tarjetas de crédito.
- Las tarjetas mantienen límite, crédito utilizado y disponible. Sus gastos
  aumentan el pasivo de crédito y no se contabilizan como efectivo disponible.

La migración `2026_12_11_000001_create_accounting_foundation.php` crea el
catálogo inicial, las tablas contables y los registros de papelería y gastos.
La migración `2026_12_11_000002_add_bank_institutions_and_credit_cards.php`
agrupa las cuentas existentes por banco y añade tarjetas de crédito.
La migración `2026_12_16_000001_create_manual_income_and_financial_categories.php`
añade ingresos manuales y categorías financieras; también conserva como
categorías de gasto los nombres ya usados en registros existentes.
La migración `2026_12_16_000002_add_split_account_to_expenses.php` permite
distribuir un gasto entre dos cuentas financieras.
Debe aplicarse explícitamente con respaldo previo:

```powershell
php artisan migrate --pretend --force
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force
```

El seeder actualiza permisos sin borrar configuraciones existentes. No ejecutes
la migración automáticamente durante el arranque del contenedor.

## Supabase

El proyecto Supabase `crm` es una base PostgreSQL independiente, en la región
East US (North Virginia). Laravel usa una conexión PostgreSQL privada desde el
servidor; no se necesita la Data API de Supabase para el frontend.

Configura las variables `DB_*` y `DB_SSLMODE=require` en el `.env` local usando
los datos de conexión de Supabase. Nunca pegues la contraseña en el chat ni la
incluyas en el frontend o en el repositorio. Para una base vacía de desarrollo o
preview, ejecuta las migraciones y la siembra inicial:

```powershell
php artisan migrate --seed
```

La siembra crea los roles Administrador, Operador y Solo lectura con permisos
iniciales. En una base que ya tiene datos, no repitas `--seed` a ciegas: revisa
los cambios de la siembra antes de aplicarlos. Row Level Security está habilitado
para las tablas nuevas y el acceso por Data API y las concesiones automáticas
están deshabilitados. Las reglas de autorización de cada módulo deben aplicarse
en sus rutas y políticas al implementarlos.

### Fotos de usuarios y clientes

Las fotos se guardan en un bucket **privado** de Supabase Storage y Laravel
entrega URLs firmadas de corta duración. Crea el bucket configurado como privado
en Supabase Storage (por defecto `ete-crm-private`) y define en el `.env` del
servidor:

```dotenv
SUPABASE_URL=https://<project-ref>.supabase.co
SUPABASE_SERVICE_ROLE_KEY=<clave-secreta-del-servidor>
SUPABASE_STORAGE_BUCKET=ete-crm-private
```

La clave `SUPABASE_SERVICE_ROLE_KEY` solo debe existir en el servidor (por
ejemplo, en variables de entorno de Vercel); nunca debe llevar prefijo `VITE_`,
ni exponerse en React, Git o el navegador. Se aceptan imágenes JPG, PNG y WebP
hasta 5 MB. Los objetos no son públicos; las URLs firmadas expiran en 15 minutos.
Las fotos heredadas de clientes en `foto_url` se conservan.

### Respaldos y cambios de esquema

Antes de cada migración en una base con datos:

1. Confirma que estás apuntando al proyecto y entorno correctos. No uses
   credenciales de producción en pruebas ni en CI.
2. Crea un respaldo lógico de PostgreSQL con `pg_dump` y guárdalo fuera del
   repositorio, en un disco o almacenamiento privado con acceso restringido.
   Instala las herramientas de línea de comandos de PostgreSQL y prepara
   `SUPABASE_DB_URL` en la sesión local con la cadena de conexión correcta y
   SSL; no la escribas en archivos del proyecto, comandos guardados ni chats.
   Puedes usar el endpoint de conexión directa o el pooler de sesión de
   Supabase si la red no permite la conexión directa.

    En PowerShell:

    ```powershell
    $backupDirectory = Join-Path $env:USERPROFILE "ete-crm-backups"
    New-Item -ItemType Directory -Force $backupDirectory | Out-Null
    $backupFile = Join-Path $backupDirectory "ete-crm-$((Get-Date).ToString('yyyyMMdd-HHmm')).dump"
    pg_dump --format=custom --no-owner --file="$backupFile" --dbname="$env:SUPABASE_DB_URL"
    if ($LASTEXITCODE -ne 0) { throw "Falló pg_dump; no continúes con la migración." }
    Get-Item $backupFile
    ```

    Para probar la copia, configura `SUPABASE_RESTORE_DB_URL` con la conexión a
    una base de pruebas vacía y separada de la original, y restáurala allí:

    ```powershell
    if (-not $env:SUPABASE_RESTORE_DB_URL) { throw "Configura primero la base de restauración de pruebas." }
    pg_restore --exit-on-error --no-owner --dbname="$env:SUPABASE_RESTORE_DB_URL" "$backupFile"
    if ($LASTEXITCODE -ne 0) { throw "Falló la restauración de prueba." }
    ```

3. Prueba la migración primero en un proyecto/base de preview restaurado o
   equivalente, y revisa las migraciones pendientes con
   `php artisan migrate:status`. `php artisan migrate --pretend --force` permite
   inspeccionar las consultas que Laravel ejecutaría sin aplicarlas, pero no
   sustituye una prueba.
4. Solo después de comprobar el respaldo y la prueba, despliega el código y
   ejecuta `php artisan migrate --force` apuntando explícitamente al entorno
   deseado. No ejecutes migraciones automáticamente al arrancar Vercel. Evita
   cambios incompatibles que requieran que el nuevo código y el esquema cambien
   al mismo tiempo.
5. No ejecutes `migrate:rollback` ni restaures encima de la base original como
   primer intento de recuperación: pueden borrar cambios posteriores. Restaura
   primero el `.dump` en una base/proyecto separado y valida la aplicación y los
   datos antes de decidir una recuperación.

Para una base de producción con datos reales, usa como punto de partida un
respaldo diario, 30 días de retención y una restauración de prueba trimestral;
además, conserva uno antes de cada migración. Guarda las copias fuera de
Supabase y del repositorio, cifradas y con acceso restringido. Comprueba en el
panel de Supabase qué respaldos automáticos y recuperación a un punto en el
tiempo incluye el plan contratado; no asumas que están habilitados ni que
reemplazan una copia independiente. `pg_dump` respalda la base de datos, no los
archivos de Storage; si la aplicación empieza a guardar archivos allí, define y
prueba un respaldo separado para los buckets.

## Preview en Vercel

El proyecto usa el Container Runtime beta de Vercel para ejecutar Laravel con
PHP-FPM y Nginx; no es una exportación estática de React. Importa
`Dadminete/ETE-CRM` en Vercel y confirma el framework **Container**. El
`Dockerfile.vercel` y `vercel.json` preparan el contenedor en la región `iad1`,
cercana a la base Supabase de Virginia.

Configura estas variables en el entorno **Preview** de Vercel, usando los
valores de conexión de Supabase. Introduce los secretos directamente en Vercel,
nunca en Git ni en el chat:

- `APP_ENV=production`, `APP_DEBUG=false` y `APP_URL` con la URL asignada al
  preview.
- `APP_KEY`, generado localmente con `php artisan key:generate --show`.
- `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
  `DB_PASSWORD` y `DB_SSLMODE=require`.
- `SUPABASE_URL`, `SUPABASE_SERVICE_ROLE_KEY` y
  `SUPABASE_STORAGE_BUCKET` para guardar fotos en el bucket privado.
- `LOG_CHANNEL=stderr`, `SESSION_DRIVER=database`,
  `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database` y
  `QUEUE_CONNECTION=database`.
- `VIEW_COMPILED_PATH=/tmp/ete-crm/views`, porque el filesystem del contenedor
  es efímero.

El formulario `/setup` solo se habilita localmente y mientras no exista ningún
usuario. Crea el administrador contra la base de preview antes de desplegar; no
abras una ruta pública de bootstrap. No ejecutes migraciones automáticamente
durante el arranque del contenedor. El correo de recuperación tampoco se enviará
hasta configurar un proveedor SMTP. Las colas y el almacenamiento persistente de
archivos deberán configurarse aparte antes de añadir procesos en segundo plano
o cargas de documentos.

## MikroTik

La aplicación todavía no aplica cambios en routers. La integración deberá
empezar con consultas de solo lectura y utilizar una red privada o VPN,
credenciales limitadas y auditoría antes de habilitar suspensiones o
reconexiones.

## Licencia del starter kit

Esta aplicación parte del [starter kit oficial React de Laravel](https://github.com/laravel/react-starter-kit),
publicado bajo licencia MIT.

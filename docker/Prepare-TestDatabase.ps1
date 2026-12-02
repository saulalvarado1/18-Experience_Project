param(
    [string]$EnvFile = '.env.docker',
    [ValidatePattern('^db_18exp_[a-z0-9_]+_test$')][string]$Database = 'db_18exp_regresion_test',
    [switch]$RunTests
)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Push-Location $root
try {
    $configuration = @{}
    foreach ($line in [IO.File]::ReadAllLines((Resolve-Path $EnvFile).Path)) {
        if ($line -match '^([A-Z_]+)=(.*)$') { $configuration[$Matches[1]] = $Matches[2].Trim('"') }
    }
    if ($Database -eq $configuration.DB_DATABASE) { throw 'No se permite utilizar la base operativa.' }
    $dbUser = $configuration.DB_USERNAME
    if (-not $dbUser) { throw 'Falta DB_USERNAME en la configuración local.' }
    function Invoke-TestCompose([string[]]$DockerArgs) {
        & docker compose --env-file $EnvFile @DockerArgs
        if ($LASTEXITCODE -ne 0) { throw 'Falló la preparación/prueba aislada. No se elimina ni sobrescribe ninguna base existente.' }
    }
    # createdb rechaza un nombre existente: nunca se borra ni se reimporta una base utilizada.
    Invoke-TestCompose -DockerArgs @('exec','-T','db','createdb','-U',$dbUser,$Database)
    Invoke-TestCompose -DockerArgs @('cp','docker/postgres/init/01-db_18_experience.sql','db:/tmp/18exp-regression-fixture.sql')
    Invoke-TestCompose -DockerArgs @('exec','-T','db','psql','-X','-q','-U',$dbUser,'-d',$Database,'-v','ON_ERROR_STOP=1','-f','/tmp/18exp-regression-fixture.sql')
    Invoke-TestCompose -DockerArgs @('exec','-T','--user','www-data','-e','APP_ENV=testing','-e',"DB_DATABASE=$Database",'app','php','tests/Support/verify-incremental.php')
    Invoke-TestCompose -DockerArgs @('exec','-T','--user','www-data','-e','APP_ENV=testing','-e',"DB_DATABASE=$Database",'app','php','artisan','db:seed','--class=DemoTacnaSeeder','--force')
    if ($RunTests) {
        Invoke-TestCompose -DockerArgs @('exec','-T','--user','www-data','-e','APP_ENV=testing','-e',"DB_DATABASE=$Database",'app','php','vendor/phpunit/phpunit/phpunit')
    }
    Write-Output "Base aislada preparada: $Database. La base operativa permanece intacta."
} finally {
    Pop-Location
}

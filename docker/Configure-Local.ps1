param(
    [string]$OutputPath = '.env.docker',
    [ValidatePattern('^[a-z0-9][a-z0-9_-]*$')][string]$ProjectName = '18experience',
    [ValidateRange(1024,65535)][int]$AppPort = 8000,
    [ValidateRange(1024,65535)][int]$DbPort = 5433
)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
if (-not [IO.Path]::IsPathRooted($OutputPath)) { $OutputPath = Join-Path $root $OutputPath }
$OutputPath = [IO.Path]::GetFullPath($OutputPath)
if ((Split-Path $OutputPath -Parent) -ne $root -or (Split-Path $OutputPath -Leaf) -notmatch '^\.env\.docker(?:\.[a-zA-Z0-9_-]+)?$') {
    throw 'El archivo debe ser .env.docker o .env.docker.<entorno> en la raíz del proyecto.'
}
if (Test-Path -LiteralPath $OutputPath) { throw 'El archivo ya existe. No se sobrescriben claves ni contraseñas existentes.' }
function New-LocalSecret {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return [Convert]::ToBase64String($bytes)
}
$content = [IO.File]::ReadAllText((Join-Path $root '.env.docker.example'))
$values = @{
    DOCKER_ENV_FILE = (Split-Path $OutputPath -Leaf)
    COMPOSE_PROJECT_NAME = $ProjectName
    APP_PORT = $AppPort
    DB_FORWARD_PORT = $DbPort
    APP_URL = "http://localhost:$AppPort"
    APP_KEY = 'base64:' + (New-LocalSecret)
    DB_PASSWORD = (New-LocalSecret)
    LOCAL_DEMO_PASSWORD = (New-LocalSecret)
}
foreach ($name in $values.Keys) {
    $content = [regex]::Replace($content, "(?m)^$name=.*$", "$name=$($values[$name])")
}
[IO.File]::WriteAllText($OutputPath, $content, (New-Object Text.UTF8Encoding $false))
Write-Output 'Configuración local creada con credenciales aleatorias. No se muestran valores sensibles.'
Write-Output "Usar: docker compose --env-file $(Split-Path $OutputPath -Leaf) up -d --build"

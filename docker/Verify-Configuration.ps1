param([string]$EnvFile = '.env.docker')
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Push-Location $root
try {
    $values = @{}
    foreach ($line in [IO.File]::ReadAllLines((Resolve-Path $EnvFile).Path)) {
        if ($line -match '^([A-Z_]+)=(.*)$') { $values[$Matches[1]] = $Matches[2].Trim('"') }
    }
    # Se captura en memoria; no se imprime la salida expandida de Compose.
    $json = & docker compose --env-file $EnvFile config --format json
    if ($LASTEXITCODE -ne 0) { throw 'Compose rechazó la configuración.' }
    $model = $json | ConvertFrom-Json
    foreach ($name in @('APP_KEY', 'DB_PASSWORD', 'LOCAL_DEMO_PASSWORD')) {
        if (-not $values[$name] -or $model.services.app.environment.$name -ne $values[$name]) {
            throw "La interpolación/env_file no coincide para $name; revise variables del shell."
        }
    }
    if ($model.services.db.environment.POSTGRES_PASSWORD -ne $values.DB_PASSWORD) {
        throw 'Las credenciales de aplicación y servidor no coinciden.'
    }
    $before = (Get-FileHash -LiteralPath $EnvFile -Algorithm SHA256).Hash
    $rejected = $false
    try { & (Join-Path $PSScriptRoot 'Configure-Local.ps1') -OutputPath $EnvFile | Out-Null } catch { $rejected = $true }
    if (-not $rejected -or (Get-FileHash -LiteralPath $EnvFile -Algorithm SHA256).Hash -ne $before) {
        throw 'La configuración existente no quedó protegida frente a sobrescritura.'
    }
    & git check-ignore --quiet -- $EnvFile
    if ($LASTEXITCODE -ne 0) { throw 'El archivo local debe estar ignorado por Git.' }
    Write-Output 'CONFIGURACION_OK: interpolación, env_file, contraseña única y conservación del archivo existente.'
} finally {
    Pop-Location
}

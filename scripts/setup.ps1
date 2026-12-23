# Local bootstrap for Windows (PowerShell). Requires Docker Desktop and Git LFS.
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
git lfs pull
docker compose up -d --build --wait --wait-timeout 300
docker compose ps
$base = "http://localhost:$((Select-String -Path .env -Pattern '^FRONTEND_PORT=(\d+)').Matches.Groups[1].Value)"
(Invoke-RestMethod "$base/api/health") | ConvertTo-Json
Write-Host "Stack is up: $base"

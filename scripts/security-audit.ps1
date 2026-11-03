$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $false
try {
    [Console]::OutputEncoding = [System.Text.Encoding]::UTF8
    $OutputEncoding = [System.Text.Encoding]::UTF8
} catch {
    Write-Verbose "No se pudo forzar UTF-8 en la consola."
}

$root = Split-Path -Parent $PSScriptRoot
$reportDir = Join-Path $root 'security/reports'
New-Item -ItemType Directory -Path $reportDir -Force | Out-Null

function Resolve-Php {
    if ($env:PHP_BINARY -and (Test-Path -LiteralPath $env:PHP_BINARY)) {
        return $env:PHP_BINARY
    }

    $command = Get-Command php -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    $candidates = @(
        'C:\laragon\bin\php\php-8.4.21-Win32-vs17-x64\php.exe',
        'C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe'
    )

    foreach ($candidate in $candidates) {
        if (Test-Path -LiteralPath $candidate) {
            return $candidate
        }
    }

    throw 'No se encontro PHP. Defina PHP_BINARY o agregue php al PATH.'
}

function Resolve-Composer {
    $command = Get-Command composer -ErrorAction SilentlyContinue
    if ($command) {
        return @{ Type = 'binary'; Path = $command.Source }
    }

    $phar = 'C:\laragon\bin\composer\composer.phar'
    if (Test-Path -LiteralPath $phar) {
        return @{ Type = 'phar'; Path = $phar }
    }

    throw 'No se encontro Composer. Agregue composer al PATH o instale composer.phar.'
}

$php = Resolve-Php
$composer = Resolve-Composer

Write-Host "PHP: $php"
Write-Host "Composer: $($composer.Path)"

Push-Location $root
try {
    if ($composer.Type -eq 'phar') {
        $composerRaw = & $php $composer.Path audit --format=json --no-interaction 2>$null | Out-String
    } else {
        $composerRaw = & $composer.Path audit --format=json --no-interaction 2>$null | Out-String
    }

    $composerExit = $LASTEXITCODE
    $composerJsonPath = Join-Path $reportDir 'composer-audit.json'
    Set-Content -LiteralPath $composerJsonPath -Value $composerRaw -Encoding UTF8

    $npmRaw = npm audit --json 2>$null | Out-String
    $npmExit = $LASTEXITCODE
    $npmJsonPath = Join-Path $reportDir 'npm-audit.json'
    Set-Content -LiteralPath $npmJsonPath -Value $npmRaw -Encoding UTF8

    $composerAudit = $null
    $npmAudit = $null

    try {
        $composerAudit = $composerRaw | ConvertFrom-Json
    } catch {
        Write-Warning "No se pudo parsear composer audit: $($_.Exception.Message)"
    }

    try {
        $npmAudit = $npmRaw | ConvertFrom-Json
    } catch {
        Write-Warning "No se pudo parsear npm audit: $($_.Exception.Message)"
    }

    $composerAdvisories = @()
    if ($composerAudit -and $composerAudit.advisories) {
        foreach ($package in $composerAudit.advisories.PSObject.Properties) {
            foreach ($advisory in @($package.Value)) {
                $composerAdvisories += [pscustomobject]@{
                    package = $package.Name
                    severity = if ($advisory.severity) { $advisory.severity } else { 'unknown' }
                    title = $advisory.title
                    cve = $advisory.cve
                    affected = $advisory.affectedVersions
                    link = $advisory.link
                }
            }
        }
    }

    $npmVulnerabilities = @()
    if ($npmAudit -and $npmAudit.vulnerabilities) {
        foreach ($package in $npmAudit.vulnerabilities.PSObject.Properties) {
            $npmVulnerabilities += [pscustomobject]@{
                package = $package.Name
                severity = $package.Value.severity
                direct = $package.Value.isDirect
                fixAvailable = $package.Value.fixAvailable
            }
        }
    }

    $composerCounts = $composerAdvisories | Group-Object severity | Sort-Object Name
    $npmCounts = $npmVulnerabilities | Group-Object severity | Sort-Object Name

    $lines = @(
        '# Auditoria de dependencias',
        '',
        "Generado: $(Get-Date -Format o)",
        '',
        '## Composer',
        '',
        "Exit code: $composerExit",
        "Advisories: $($composerAdvisories.Count)",
        ''
    )

    foreach ($group in $composerCounts) {
        $lines += "- $($group.Name): $($group.Count)"
    }

    $lines += ''
    $lines += '| Paquete | Severidad | CVE | Titulo |'
    $lines += '| --- | --- | --- | --- |'

    foreach ($advisory in $composerAdvisories | Sort-Object severity, package) {
        $title = ([string]$advisory.title).Replace('|', '\|')
        $lines += "| $($advisory.package) | $($advisory.severity) | $($advisory.cve) | $title |"
    }

    $lines += ''
    $lines += '## npm'
    $lines += ''
    $lines += "Exit code: $npmExit"
    $lines += "Vulnerabilidades: $($npmVulnerabilities.Count)"
    $lines += ''

    foreach ($group in $npmCounts) {
        $lines += "- $($group.Name): $($group.Count)"
    }

    $lines += ''
    $lines += '| Paquete | Severidad | Directa | Fix disponible |'
    $lines += '| --- | --- | --- | --- |'

    foreach ($vulnerability in $npmVulnerabilities | Sort-Object severity, package) {
        $fix = $vulnerability.fixAvailable
        if ($fix -is [bool]) {
            $fixText = [string]$fix
        } elseif ($fix) {
            $fixText = "$($fix.name)@$($fix.version)"
        } else {
            $fixText = ''
        }

        $lines += "| $($vulnerability.package) | $($vulnerability.severity) | $($vulnerability.direct) | $fixText |"
    }

    $lines += ''
    $lines += 'Nota: npm audit incluye dependencias de desarrollo; no todas llegan al bundle de produccion.'
    $lines += ''

    Set-Content -LiteralPath (Join-Path $reportDir 'dependencies.md') -Value ($lines -join [Environment]::NewLine) -Encoding UTF8

    Write-Host "Composer advisories: $($composerAdvisories.Count)"
    Write-Host "npm vulnerabilities: $($npmVulnerabilities.Count)"
    Write-Host "Reportes: security/reports/dependencies.md, composer-audit.json, npm-audit.json"
} finally {
    Pop-Location
}

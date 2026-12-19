$ErrorActionPreference = 'Stop'
$taskRoot = Split-Path -Parent $PSScriptRoot
$releaseRoot = Join-Path $taskRoot 'storage/app/private/connector-releases/0.2.0'
New-Item -ItemType Directory -Force -Path $releaseRoot | Out-Null
$taskOriginalGoOS = $env:GOOS
$taskOriginalGoArch = $env:GOARCH
$manifest = @{}
Push-Location $PSScriptRoot
try {
    $env:GOARCH = 'amd64'
    foreach ($target in @('windows', 'linux')) {
        $env:GOOS = $target
        $name = 'nusanet-connector-' + $target + '-amd64'
        if ($target -eq 'windows') { $name += '.exe' }
        $outputPath = Join-Path $releaseRoot $name
        go build -trimpath -ldflags='-s -w' -o $outputPath .
        if ($LASTEXITCODE -ne 0) { throw 'Build connector gagal.' }
        $manifest[$target + '-amd64'] = @{ sha256 = (Get-FileHash -Algorithm SHA256 -LiteralPath $outputPath).Hash.ToLowerInvariant(); bytes = (Get-Item -LiteralPath $outputPath).Length }
    }
    [System.IO.File]::WriteAllText((Join-Path $releaseRoot 'manifest.json'), ($manifest | ConvertTo-Json -Depth 4), [System.Text.UTF8Encoding]::new($false))
} finally {
    $env:GOOS = $taskOriginalGoOS
    $env:GOARCH = $taskOriginalGoArch
    Pop-Location
}
Write-Output 'Program Windows/Linux 0.2.0 dan manifest privat tersedia.'

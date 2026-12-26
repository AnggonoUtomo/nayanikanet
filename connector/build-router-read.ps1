param([string]$OutputDirectory = '')
$ErrorActionPreference = 'Stop'
$readerTaskRoot = Split-Path -Parent $PSScriptRoot
$readerBuildRoot = if ($OutputDirectory) { [IO.Path]::GetFullPath($OutputDirectory) } else { Join-Path $readerTaskRoot 'storage/app/private/secure-tunnel/TASK-NN-021/build' }
$readerPrivateRoot = [IO.Path]::GetFullPath((Join-Path $readerTaskRoot 'storage/app/private')) + [IO.Path]::DirectorySeparatorChar
if (-not ([IO.Path]::GetFullPath($readerBuildRoot) + [IO.Path]::DirectorySeparatorChar).StartsWith($readerPrivateRoot, [StringComparison]::OrdinalIgnoreCase)) { throw 'Hasil build harus berada dalam penyimpanan privat workspace.' }
New-Item -ItemType Directory -Force -Path $readerBuildRoot | Out-Null
$readerOriginalGoOS = $env:GOOS
$readerOriginalGoArch = $env:GOARCH
$readerManifest = @{ protocol = 'server-read/1'; runtimeVerified = @(); tunnelVerified = $false; artifacts = @{} }
Push-Location $PSScriptRoot
try {
    $env:GOARCH = 'amd64'
    foreach ($readerTarget in @('windows', 'linux')) {
        $env:GOOS = $readerTarget
        $readerName = 'nusanet-router-read-' + $readerTarget + '-amd64'
        if ($readerTarget -eq 'windows') { $readerName += '.exe' }
        $readerPath = Join-Path $readerBuildRoot $readerName
        go build -trimpath -ldflags='-s -w' -o $readerPath ./cmd/router-read
        if ($LASTEXITCODE -ne 0) { throw 'Build pembaca server gagal.' }
        $readerManifest.artifacts[$readerTarget + '-amd64'] = @{
            sha256 = (Get-FileHash -Algorithm SHA256 -LiteralPath $readerPath).Hash.ToLowerInvariant()
            bytes = (Get-Item -LiteralPath $readerPath).Length
        }
    }
    [IO.File]::WriteAllText((Join-Path $readerBuildRoot 'manifest.json'), ($readerManifest | ConvertTo-Json -Depth 5), [Text.UTF8Encoding]::new($false))
} finally {
    $env:GOOS = $readerOriginalGoOS
    $env:GOARCH = $readerOriginalGoArch
    Pop-Location
}
Write-Output 'Build pembaca Windows/Linux tersedia secara privat; tidak memasang atau menjalankan tunnel.'

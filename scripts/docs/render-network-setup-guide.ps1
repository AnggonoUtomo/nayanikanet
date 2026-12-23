param([string]$ProjectRoot = (Split-Path (Split-Path $PSScriptRoot -Parent) -Parent))

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Runtime.WindowsRuntime
Add-Type -AssemblyName System.Drawing
[Windows.Storage.StorageFile, Windows.Storage, ContentType = WindowsRuntime] | Out-Null
[Windows.Data.Pdf.PdfDocument, Windows.Data.Pdf, ContentType = WindowsRuntime] | Out-Null
[Windows.Storage.Streams.InMemoryRandomAccessStream, Windows.Storage.Streams, ContentType = WindowsRuntime] | Out-Null

function Wait-Operation($Operation, [Type]$ResultType) {
    $method = [System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and $_.IsGenericMethod -and $_.GetParameters().Count -eq 1 -and
        $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1'
    } | Select-Object -First 1
    $task = $method.MakeGenericMethod($ResultType).Invoke($null, @($Operation))
    $task.GetAwaiter().GetResult()
}
function Wait-Action($Action) {
    $method = [System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {
        $_.Name -eq 'AsTask' -and -not $_.IsGenericMethod -and $_.GetParameters().Count -eq 1 -and
        $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncAction'
    } | Select-Object -First 1
    $task = $method.Invoke($null, @($Action))
    $task.GetAwaiter().GetResult() | Out-Null
}

$root = (Resolve-Path -LiteralPath $ProjectRoot).Path
$temporary = Join-Path $root 'storage/framework/testing/network-setup-guide'
$manifestPath = Join-Path $root 'output/pdf/network-setup-guide-manifest.json'
$manifest = Get-Content -LiteralPath $manifestPath -Raw -Encoding UTF8 | ConvertFrom-Json
$report = @()
foreach ($publication in @($manifest)) {
    $pdfPath = Join-Path $root $publication.file
    if ((Get-FileHash -LiteralPath $pdfPath -Algorithm SHA256).Hash.ToLowerInvariant() -ne $publication.sha256) { throw 'Hash PDF tidak sesuai manifest.' }
    $file = Wait-Operation ([Windows.Storage.StorageFile]::GetFileFromPathAsync($pdfPath.Replace('/', '\'))) ([Windows.Storage.StorageFile])
    $pdf = Wait-Operation ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($file)) ([Windows.Data.Pdf.PdfDocument])
    if ($pdf.PageCount -ne $publication.expectedPages) { throw 'Jumlah halaman PDF tidak sesuai naskah.' }
    $destination = Join-Path $temporary $publication.edition
    New-Item -ItemType Directory -Path $destination -Force | Out-Null
    $pageReports = @()
    for ($index = 0; $index -lt $pdf.PageCount; $index++) {
        $page = $pdf.GetPage($index)
        $stream = New-Object Windows.Storage.Streams.InMemoryRandomAccessStream
        $options = New-Object Windows.Data.Pdf.PdfPageRenderOptions
        $options.DestinationWidth = 900
        Wait-Action ($page.RenderToStreamAsync($stream, $options))
        $stream.Seek(0)
        $reader = [System.IO.WindowsRuntimeStreamExtensions]::AsStreamForRead($stream)
        $png = Join-Path $destination ('page-{0:D3}.png' -f ($index + 1))
        $output = [System.IO.File]::Create($png)
        $reader.CopyTo($output)
        $output.Dispose(); $reader.Dispose(); $stream.Dispose(); $page.Dispose()
        $bitmap = [System.Drawing.Bitmap]::FromFile($png)
        $ink = 0
        for ($x = 40; $x -lt ($bitmap.Width - 40); $x += 14) {
            for ($y = 85; $y -lt ($bitmap.Height - 85); $y += 14) {
                $pixel = $bitmap.GetPixel($x, $y)
                if ($pixel.R -lt 210 -or $pixel.G -lt 210 -or $pixel.B -lt 210) { $ink++ }
            }
        }
        $bitmap.Dispose()
        if ($ink -lt 10) { throw "Halaman kosong: $png" }
        $pageReports += @{ page = $index + 1; inkSamples = $ink }
    }
    # Lembar kontak untuk meninjau seluruh halaman, bukan hanya sampul.
    $font = New-Object System.Drawing.Font('Arial', 12)
    for ($start = 0; $start -lt $pdf.PageCount; $start += 12) {
        $sheet = New-Object System.Drawing.Bitmap(1000, 1530)
        $graphics = [System.Drawing.Graphics]::FromImage($sheet)
        $graphics.Clear([System.Drawing.Color]::LightGray)
        for ($offset = 0; $offset -lt 12 -and ($start + $offset) -lt $pdf.PageCount; $offset++) {
            $number = $start + $offset + 1
            $image = [System.Drawing.Image]::FromFile((Join-Path $destination ('page-{0:D3}.png' -f $number)))
            $left = ($offset % 3) * 333 + 9
            $top = [math]::Floor($offset / 3) * 382 + 23
            $graphics.DrawImage($image, [int]$left, [int]$top, 260, 367)
            $graphics.DrawString("$number", $font, [System.Drawing.Brushes]::Black, [single]$left, [single]($top - 21))
            $image.Dispose()
        }
        $sheet.Save((Join-Path $destination ('contact-{0:D3}.png' -f ($start + 1))), [System.Drawing.Imaging.ImageFormat]::Png)
        $graphics.Dispose(); $sheet.Dispose()
    }
    $font.Dispose()
    $publication | Add-Member -NotePropertyName pageCount -NotePropertyValue $pdf.PageCount -Force
    $publication | Add-Member -NotePropertyName nonblankPages -NotePropertyValue $pageReports.Count -Force
    $report += @{ edition = $publication.edition; pageCount = $pdf.PageCount; pages = $pageReports }
    Write-Output "PASS: $($publication.edition), $($pdf.PageCount) halaman terbuka, dirender dan tidak kosong."
}
[System.IO.File]::WriteAllText((Join-Path $temporary 'pages-report.json'), (ConvertTo-Json -InputObject $report -Depth 6))
[System.IO.File]::WriteAllText($manifestPath, (ConvertTo-Json -InputObject $manifest -Depth 10))

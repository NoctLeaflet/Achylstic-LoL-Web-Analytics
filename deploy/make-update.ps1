<#
.SYNOPSIS
    Builds the zips that update the live site on a cPanel account without Terminal.

.DESCRIPTION
    Creates two zips in the Downloads folder (see docs/DEPLOY-CPANEL.md):

      achylstic-update-app.zip     extract into /home/<user>/achylstic
      achylstic-update-public.zip  extract into /home/<user>/public_html

    The code is the last git commit, the dependencies are installed without the
    development packages and the CSS/JS are built first. An update never contains
    .env, the storage folder or public_html/.htaccess, so the settings, data
    files, PHP version and HTTPS redirect on the server stay as they are.

.PARAMETER FirstInstall
    For a brand new server: also include the storage folders, .htaccess and
    .env.production.example (copy it to .env on the server and fill it in).

.EXAMPLE
    .\deploy\make-update.ps1
#>
param(
    [switch]$FirstInstall,
    [string]$Output = (Join-Path $HOME 'Downloads'),
    [string]$Php = 'C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe',
    [string]$Composer = 'C:\laragon\bin\composer\composer.phar',
    [string]$Git = 'C:\laragon\bin\git\cmd\git.exe'
)

# Native tools write progress to stderr, so their exit codes are checked instead.
$ErrorActionPreference = 'Continue'
$root = Split-Path -Parent $PSScriptRoot
$tar = Join-Path $env:SystemRoot 'System32\tar.exe'
$utf8 = New-Object System.Text.UTF8Encoding($false)

function Assert-Success([string]$step) {
    if ($LASTEXITCODE -ne 0) { throw "$step gagal (kode $LASTEXITCODE)." }
}

foreach ($tool in $Php, $Composer, $Git, $tar) {
    if (-not (Test-Path -LiteralPath $tool)) { throw "Tidak ditemukan: $tool" }
}

$changes = & $Git -C $root status --porcelain
if ($changes) {
    Write-Warning 'Ada perubahan yang belum di-commit. Yang dikemas adalah commit terakhir, jadi commit dulu perubahan yang mau dinaikkan.'
}
Write-Host "Versi yang dikemas: $(& $Git -C $root log -1 --oneline)"

$kind = if ($FirstInstall) { 'install' } else { 'update' }
$stage = Join-Path ([IO.Path]::GetTempPath()) ('achylstic-' + [Guid]::NewGuid().ToString('N'))
$app = Join-Path $stage 'app'
$web = Join-Path $stage 'public_html'

try {
    New-Item -ItemType Directory -Force $app -ErrorAction Stop | Out-Null

    Write-Host '1/4 Membangun CSS dan JavaScript...'
    Push-Location $root
    try { & npm.cmd run build; Assert-Success 'npm run build' } finally { Pop-Location }

    Write-Host '2/4 Menyalin kode dari commit terakhir...'
    & $Git -C $root archive --format=tar -o "$stage\source.tar" HEAD
    Assert-Success 'git archive'
    & $tar -x -f "$stage\source.tar" -C $app
    Assert-Success 'Ekstrak kode'

    Write-Host '3/4 Menyiapkan dependensi tanpa paket development...'
    & robocopy.exe "$root\vendor" "$app\vendor" /E /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Menyalin vendor gagal (kode $LASTEXITCODE)." }
    # Every package is already in the copied vendor folder, so Composer only removes the
    # development ones. Without network access it does not sit waiting for the internet.
    $network = $env:COMPOSER_DISABLE_NETWORK
    $env:COMPOSER_DISABLE_NETWORK = '1'
    try {
        & $Php $Composer install "--working-dir=$app" --no-dev --optimize-autoloader --no-interaction --quiet
        Assert-Success 'composer install (kalau paket kurang, jalankan "composer install" di folder proyek)'
    } finally { $env:COMPOSER_DISABLE_NETWORK = $network }

    Move-Item "$app\public" $web -ErrorAction Stop

    # Things the server does not need.
    foreach ($extra in 'tests', 'docs', 'deploy', 'CLAUDE.md', 'start-achylstic.bat', 'phpunit.xml') {
        if (Test-Path "$app\$extra") { Remove-Item "$app\$extra" -Recurse -Force -ErrorAction Stop }
    }

    if ($FirstInstall) {
        Remove-Item "$app\.env.example" -Force -ErrorAction Stop
        Get-ChildItem "$app\storage\logs" -Filter *.log | Remove-Item -Force
    } else {
        # The server keeps its own settings, logs, sessions and backups.
        Get-ChildItem $app -Force -Filter '.env*' | Remove-Item -Force -ErrorAction Stop
        Remove-Item "$app\storage" -Recurse -Force -ErrorAction Stop
        # cPanel writes the PHP version and the HTTPS redirect into the server's .htaccess.
        Remove-Item "$web\.htaccess" -Force -ErrorAction Stop
    }

    Copy-Item "$root\public\build" "$web\build" -Recurse -ErrorAction Stop

    # The web root is public_html, next to the project folder "achylstic".
    $index = [IO.File]::ReadAllText("$web\index.php", $utf8)
    foreach ($part in 'storage', 'vendor', 'bootstrap') {
        $from = "__DIR__.'/../$part/"
        if (-not $index.Contains($from)) { throw "public/index.php berubah: '$from' tidak ditemukan." }
        $index = $index.Replace($from, "__DIR__.'/../achylstic/$part/")
    }
    if (-not $index.Contains('$app->handleRequest(')) { throw 'public/index.php berubah: handleRequest tidak ditemukan.' }
    $index = $index.Replace('$app->handleRequest(', "// The web root is public_html, next to the project folder.`n`$app->usePublicPath(__DIR__);`n`n`$app->handleRequest(")
    [IO.File]::WriteAllText("$web\index.php", $index, $utf8)

    Write-Host '4/4 Membuat zip...'
    foreach ($pair in @(@($app, "achylstic-$kind-app.zip"), @($web, "achylstic-$kind-public.zip"))) {
        & $Php "$PSScriptRoot\zip-folder.php" $pair[0] (Join-Path $Output $pair[1])
        Assert-Success "Membuat $($pair[1])"
    }
}
finally {
    if (Test-Path $stage) { Remove-Item -LiteralPath $stage -Recurse -Force }
}

Write-Host ''
Write-Host "Selesai. File ada di $Output :"
Write-Host "  achylstic-$kind-app.zip     -> upload dan extract di folder achylstic"
Write-Host "  achylstic-$kind-public.zip  -> upload dan extract di folder public_html"
Write-Host 'Langkah lengkap: docs\DEPLOY-CPANEL.md'

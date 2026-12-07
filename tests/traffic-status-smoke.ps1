$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) { $php = 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe' }
$fixture = Join-Path $env:TEMP ('utr-traffic-' + [guid]::NewGuid().ToString('N') + '.html')
& $php (Join-Path $PSScriptRoot 'php-traffic-status-smoke.php') $fixture
if ($LASTEXITCODE -ne 0) { throw 'Traffic status PHP test failed' }
$rendered = [IO.File]::ReadAllText($fixture)
$table = [regex]::Match($rendered, '<section class="utr-panel utr-table-panel" aria-labelledby="utr-manager-table-heading">[\s\S]*?</section>').Value
if (-not $table) { throw 'Traffic detail table missing' }
$css = [IO.File]::ReadAllText((Join-Path $root 'utm-traffic-recorder/assets/admin.css'))
$script = [IO.File]::ReadAllText((Join-Path $root 'utm-traffic-recorder/assets/admin-tables.js'))
$html = @"
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Traffic Web</title><style>$css</style></head><body><main class="wrap utr-admin">$table<pre id="result">PENDING</pre></main><script>$script</script><script>
document.addEventListener('DOMContentLoaded', function () {
  try {
    function check(ok, reason) { if (!ok) throw Error(reason); }
    var table = document.querySelector('.utr-detail-table');
    var status = Array.from(table.querySelectorAll('td[data-label="Keterangan"]'));
    check(status.map(function (cell) { return cell.textContent; }).join(',') === 'Leads,Leads,Traffic,Traffic', 'initial status');
    check(status.every(function (cell) { return !cell.querySelector('input,select,button'); }), 'read only');
    var sort = table.tHead.rows[0].cells[11].querySelector('button');
    sort.focus(); check(document.activeElement === sort, 'sort keyboard focus');
    sort.click(); check(table.tBodies[0].rows[0].cells[11].textContent === 'Leads', 'ascending');
    sort.click(); check(table.tBodies[0].rows[0].cells[11].textContent === 'Traffic', 'descending');
    var mobile = document.querySelector('.utr-mobile-sort select');
    mobile.value = '11'; mobile.dispatchEvent(new Event('change'));
    check(table.tBodies[0].rows[0].cells[11].textContent === 'Leads', 'mobile sorting');
    if (innerWidth <= 782) {
      check(getComputedStyle(status[0], '::before').content.includes('Keterangan'), 'mobile label');
      check(document.documentElement.scrollWidth <= innerWidth, 'mobile overflow');
    }
    document.getElementById('result').textContent = 'TRAFFIC_UI_PASS';
  } catch(error) { document.getElementById('result').textContent = 'TRAFFIC_UI_FAIL: ' + error.message; }
});
</script></body></html>
"@
[IO.File]::WriteAllText($fixture, $html, [Text.UTF8Encoding]::new($false))
$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
foreach ($width in @(1280, 480)) {
    $profile = Join-Path $env:TEMP ('utr-traffic-profile-' + [guid]::NewGuid().ToString('N'))
    $out = $fixture + ".$width.out"
    $err = $fixture + ".$width.err"
    $image = Join-Path $env:TEMP "utr-traffic-$width.png"
    $uri = [Uri]::new($fixture).AbsoluteUri
    $p = Start-Process $chrome -ArgumentList @('--headless=new','--disable-gpu','--no-first-run',"--window-size=$width,1800", "--user-data-dir=$profile", "--screenshot=$image",'--dump-dom',$uri) -WindowStyle Hidden -Wait -PassThru -RedirectStandardOutput $out -RedirectStandardError $err
    $result = [regex]::Match([IO.File]::ReadAllText($out), '<pre id="result">([^<]+)</pre>').Groups[1].Value
    if ($result -ne 'TRAFFIC_UI_PASS') { throw "Traffic UI width $width failed: $result" }
    Write-Output "Traffic UI $width`: PASS; screenshot $image"
    Remove-Item -LiteralPath $out, $err -ErrorAction SilentlyContinue
    $tempRoot = [IO.Path]::GetFullPath($env:TEMP).TrimEnd('\') + '\'
    if ([IO.Path]::GetFullPath($profile).StartsWith($tempRoot, [StringComparison]::OrdinalIgnoreCase)) {
        Remove-Item -LiteralPath $profile -Recurse -Force -ErrorAction SilentlyContinue
    }
}
Remove-Item -LiteralPath $fixture

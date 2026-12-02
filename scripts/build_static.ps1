<#
.SYNOPSIS
  Builds a clean, static-only publishing bundle in dist-static/ for Surge deployment.
  Leaves the local PHP/MySQL admin workflow completely untouched.
#>
[CmdletBinding()]
param(
  [string]$ProjectRoot = "",
  [string]$OutDir = ""
)

$ErrorActionPreference = "Stop"

if ([string]::IsNullOrWhiteSpace($ProjectRoot)) {
  $ProjectRoot = Split-Path -Parent $PSScriptRoot
}
if ([string]::IsNullOrWhiteSpace($OutDir)) {
  $OutDir = Join-Path $ProjectRoot "dist-static"
}

if (Test-Path $OutDir) {
  Remove-Item -Path $OutDir -Recurse -Force
}
New-Item -ItemType Directory -Path $OutDir -Force | Out-Null

# Exact allowlist of public static root files
$RootFiles = @("index.html", "200.html", "style.css", "api_config.js", "app.js", "insta_qr.png", "CNAME")
foreach ($file in $RootFiles) {
  $src = Join-Path $ProjectRoot $file
  if (Test-Path $src) {
    Copy-Item -Path $src -Destination (Join-Path $OutDir $file) -Force
  }
}

# Copy only safe image formats from images/ and uploads/
$AllowedExt = @(".jpg", ".jpeg", ".png", ".webp", ".gif")
foreach ($folder in @("images", "uploads")) {
  $srcDir = Join-Path $ProjectRoot $folder
  $dstDir = Join-Path $OutDir $folder
  New-Item -ItemType Directory -Path $dstDir -Force | Out-Null

  if (Test-Path $srcDir) {
    Get-ChildItem -Path $srcDir -File | Where-Object {
      $AllowedExt -contains $_.Extension.ToLowerInvariant()
    } | ForEach-Object {
      Copy-Item -Path $_.FullName -Destination (Join-Path $dstDir $_.Name) -Force
    }
  }
}

Write-Output "Static bundle prepared at: $OutDir"
Get-ChildItem -Path $OutDir -Recurse -File | Measure-Object | ForEach-Object {
  Write-Output ("Total static files in dist-static: " + $_.Count)
}

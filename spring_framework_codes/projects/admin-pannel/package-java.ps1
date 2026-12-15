# Package the Spring Boot project while preserving its original folder structure.
# Run from the project root (the folder containing pom.xml).

$ErrorActionPreference = "Stop"
$ProjectRoot = Get-Location
$ZipName = "product-management-java-review.zip"
$ZipPath = Join-Path $ProjectRoot $ZipName
$TempRoot = Join-Path $env:TEMP ("product-management-review-" + [guid]::NewGuid().ToString("N"))

if (-not (Test-Path (Join-Path $ProjectRoot "pom.xml"))) {
    Write-Host "ERROR: pom.xml was not found. Run this script from the project root." -ForegroundColor Red
    exit 1
}

if (-not (Test-Path (Join-Path $ProjectRoot "src"))) {
    Write-Host "ERROR: src folder was not found." -ForegroundColor Red
    exit 1
}

New-Item -ItemType Directory -Path $TempRoot -Force | Out-Null

try {
    # Copy the entire src directory as a directory. This preserves
    # src/main/java and src/main/resources without flattening either path.
    Copy-Item -Path (Join-Path $ProjectRoot "src") -Destination $TempRoot -Recurse -Force
    Copy-Item -Path (Join-Path $ProjectRoot "pom.xml") -Destination $TempRoot -Force

    # Include Maven wrapper files when they exist.
    foreach ($OptionalFile in @("mvnw", "mvnw.cmd", ".mvn")) {
        $Source = Join-Path $ProjectRoot $OptionalFile
        if (Test-Path $Source) {
            Copy-Item -Path $Source -Destination $TempRoot -Recurse -Force
        }
    }

    # Check the templates that were missing or empty in the previous ZIP.
    $Templates = Join-Path $ProjectRoot "src/main/resources/templates"
    $IndexPage = Join-Path $Templates "index.html"
    $ProductForm = Join-Path $Templates "product-form.html"

    if (-not (Test-Path $IndexPage)) {
        Write-Host "WARNING: templates/index.html was not found at the standard Spring Boot location." -ForegroundColor Yellow
    }

    if (-not (Test-Path $ProductForm)) {
        Write-Host "WARNING: templates/product-form.html was not found at the standard Spring Boot location." -ForegroundColor Yellow
    }
    elseif ((Get-Item $ProductForm).Length -eq 0) {
        Write-Host "WARNING: product-form.html exists but is empty (0 bytes)." -ForegroundColor Yellow
    }

    if (Test-Path $ZipPath) {
        Remove-Item $ZipPath -Force
    }

    Compress-Archive -Path (Join-Path $TempRoot "*") -DestinationPath $ZipPath -Force

    Write-Host ""
    Write-Host "Project ZIP created successfully:" -ForegroundColor Green
    Write-Host $ZipPath
    Write-Host ""
    Write-Host "The ZIP preserves the src/main/java and src/main/resources structure."
}
finally {
    if (Test-Path $TempRoot) {
        Remove-Item $TempRoot -Recurse -Force
    }
}

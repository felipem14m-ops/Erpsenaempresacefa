param(
    [Parameter(Mandatory=$true)]
    [string]$inputDocx,

    [Parameter(Mandatory=$true)]
    [string]$outputPdf
)

$ErrorActionPreference = 'Stop'
$word = $null
$doc = $null

try {
    if (-not (Test-Path -LiteralPath $inputDocx)) {
        Write-Error "El archivo de entrada no existe: $inputDocx"
        exit 1
    }

    $outDir = Split-Path -Parent $outputPdf
    if (-not (Test-Path -LiteralPath $outDir)) {
        New-Item -ItemType Directory -Path $outDir -Force | Out-Null
    }

    $word = New-Object -ComObject Word.Application
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $word.ScreenUpdating = $false

    # wdOpenFormatAuto = 0; ReadOnly = $true
    $doc = $word.Documents.Open($inputDocx, $false, $true)

    # wdFormatPDF = 17
    $doc.SaveAs([ref]$outputPdf, [ref]17)
    
    Write-Output "SUCCESS: $outputPdf"
    exit 0
}
catch {
    Write-Error "Error al convertir documento Word a PDF: $($_.Exception.Message)"
    exit 1
}
finally {
    if ($doc -ne $null) {
        try {
            $doc.Close([ref]0) # wdDoNotSaveChanges = 0
            [System.Runtime.InteropServices.Marshal]::ReleaseComObject($doc) | Out-Null
        } catch {}
    }
    if ($word -ne $null) {
        try {
            $word.Quit()
            [System.Runtime.InteropServices.Marshal]::ReleaseComObject($word) | Out-Null
        } catch {}
    }
    [GC]::Collect()
    [GC]::WaitForPendingFinalizers()
}

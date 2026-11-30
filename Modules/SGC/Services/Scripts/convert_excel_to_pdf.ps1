param(
    [Parameter(Mandatory=$true)]
    [string]$inputFile,

    [Parameter(Mandatory=$true)]
    [string]$outputPdf
)

$ErrorActionPreference = 'Stop'
$excel = $null
$book = $null
$exitCode = 0

try {
    $excel = New-Object -ComObject Excel.Application
    $excel.Visible = $false
    $excel.DisplayAlerts = $false
    # msoAutomationSecurityForceDisable = 3: no ejecutar macros de archivos cargados
    $excel.AutomationSecurity = 3

    # UpdateLinks = 0; ReadOnly = $true
    $book = $excel.Workbooks.Open($inputFile, 0, $true)

    # xlTypePDF = 0
    $book.ExportAsFixedFormat(0, $outputPdf)
}
catch {
    [Console]::Error.WriteLine("Error al convertir Excel a PDF: $($_.Exception.Message)")
    $exitCode = 1
}
finally {
    if ($book -ne $null) {
        try { $book.Close($false) } catch {}
        [System.Runtime.InteropServices.Marshal]::ReleaseComObject($book) | Out-Null
    }
    if ($excel -ne $null) {
        try { $excel.Quit() } catch {}
        [System.Runtime.InteropServices.Marshal]::ReleaseComObject($excel) | Out-Null
    }
    [GC]::Collect()
    [GC]::WaitForPendingFinalizers()
}

exit $exitCode

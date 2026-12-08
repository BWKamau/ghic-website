$ErrorActionPreference = 'Stop'

$themeRoot = Join-Path $PSScriptRoot 'ghic-theme'
$archivePath = Join-Path $PSScriptRoot 'ghic-theme.zip'
$pluginRoot = Join-Path $PSScriptRoot 'ghic-content-manager'
$pluginArchivePath = Join-Path $PSScriptRoot 'ghic-content-manager.zip'

& node (Join-Path $PSScriptRoot 'migrate-static-content.js')
if (-not $?) {
	throw 'Could not generate the WordPress page import.'
}

Add-Type -AssemblyName System.IO.Compression
$archiveFile = [System.IO.File]::Open($archivePath, [System.IO.FileMode]::Create)
$archive = $null

try {
	$archive = New-Object System.IO.Compression.ZipArchive($archiveFile, [System.IO.Compression.ZipArchiveMode]::Create)

	Get-ChildItem $themeRoot -Recurse -File | ForEach-Object {
		$relativePath = $_.FullName.Substring($themeRoot.Length).TrimStart('\').Replace('\', '/')
		$entry = $archive.CreateEntry(('ghic-theme/' + $relativePath), [System.IO.Compression.CompressionLevel]::Optimal)
		$inputStream = [System.IO.File]::OpenRead($_.FullName)
		$outputStream = $entry.Open()

		try {
			$inputStream.CopyTo($outputStream)
		}
		finally {
			$outputStream.Dispose()
			$inputStream.Dispose()
		}
	}
}
finally {
	if ($archive) {
		$archive.Dispose()
	}
	else {
		$archiveFile.Dispose()
	}
}

Write-Output 'Created wordpress\ghic-theme.zip and wordpress\ghic-content.xml'

$pluginArchiveFile = [System.IO.File]::Open($pluginArchivePath, [System.IO.FileMode]::Create)
$pluginArchive = $null

try {
	$pluginArchive = New-Object System.IO.Compression.ZipArchive($pluginArchiveFile, [System.IO.Compression.ZipArchiveMode]::Create)

	Get-ChildItem $pluginRoot -Recurse -File | ForEach-Object {
		$relativePath = $_.FullName.Substring($pluginRoot.Length).TrimStart('\').Replace('\', '/')
		$entry = $pluginArchive.CreateEntry(('ghic-content-manager/' + $relativePath), [System.IO.Compression.CompressionLevel]::Optimal)
		$inputStream = [System.IO.File]::OpenRead($_.FullName)
		$outputStream = $entry.Open()

		try {
			$inputStream.CopyTo($outputStream)
		}
		finally {
			$outputStream.Dispose()
			$inputStream.Dispose()
		}
	}
}
finally {
	if ($pluginArchive) {
		$pluginArchive.Dispose()
	}
	else {
		$pluginArchiveFile.Dispose()
	}
}

Write-Output 'Created wordpress\ghic-content-manager.zip'

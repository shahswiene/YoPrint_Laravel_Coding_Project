$content = Get-Content C:\tools\php82\php.ini
$content = $content -replace 'post_max_size = 8M', 'post_max_size = 50M'
$content = $content -replace 'upload_max_filesize = 2M', 'upload_max_filesize = 50M'
$content = $content -replace 'memory_limit = 128M', 'memory_limit = 256M'
$content | Set-Content C:\tools\php82\php.ini
Write-Host "PHP configuration updated successfully"

$ErrorActionPreference = 'Stop'
[Console]::InputEncoding = [System.Text.Encoding]::UTF8
[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$login = [IntPtr]::Zero
$search = [IntPtr]::Zero
$initialized = $false
$stage = 'iniciar el lector'

try {
    $inputData = [Console]::In.ReadToEnd() | ConvertFrom-Json
    $nativeLibraries = Join-Path $inputData.sdkPath 'libs'
    $managedLibrary = Join-Path $inputData.sdkPath 'Demos/AccessControl1s/AccessControl1s/bin/x64Release/NetSDKCS.dll'
    if (!(Test-Path -LiteralPath (Join-Path $nativeLibraries 'dhnetsdk.dll')) -or !(Test-Path -LiteralPath $managedLibrary)) {
        throw 'SDK incompleto'
    }

    $env:Path = "$nativeLibraries;$env:Path"
    Add-Type -Path $managedLibrary
    $initialized = [NetSDKCS.NETClient]::Init($null, [IntPtr]::Zero, $null)
    if (!$initialized) { throw 'No se pudo iniciar NetSDK' }

    $stage = 'iniciar sesión en el checador'
    $device = [NetSDKCS.NET_DEVICEINFO_Ex]::new()
    $login = [NetSDKCS.NETClient]::LoginWithHighLevelSecurity(
        $inputData.ip, $inputData.port, $inputData.username, $inputData.password,
        [NetSDKCS.EM_LOGIN_SPAC_CAP_TYPE]::TCP, [IntPtr]::Zero, [ref]$device
    )
    if ($login -eq [IntPtr]::Zero) { throw 'Inicio de sesión rechazado' }

    $stage = 'consultar el historial'
    $criteria = [NetSDKCS.NET_FIND_RECORD_ACCESSCTLCARDREC_CONDITION_EX]::new()
    $criteria.dwSize = [Runtime.InteropServices.Marshal]::SizeOf($criteria)
    $criteria.bRealUTCTimeEnable = $true
    $criteria.nStartRealUTCTime = [uint32]$inputData.from
    $criteria.nEndRealUTCTime = [uint32]$inputData.to
    $found = [NetSDKCS.NETClient]::FindRecord(
        $login, [NetSDKCS.EM_NET_RECORD_TYPE]::ACCESSCTLCARDREC_EX, $criteria,
        [NetSDKCS.NET_FIND_RECORD_ACCESSCTLCARDREC_CONDITION_EX], [ref]$search, 10000
    )
    if (!$found) { throw 'No se pudo abrir la consulta' }

    $count = 0
    if (![NetSDKCS.NETClient]::QueryRecordCount($search, [ref]$count, 3000) -or $count -lt 0) {
        throw 'No se pudo consultar el total'
    }

    $stage = 'leer los registros'
    $records = [System.Collections.Generic.List[object]]::new()
    $size = [Runtime.InteropServices.Marshal]::SizeOf([type][NetSDKCS.NET_RECORDSET_ACCESS_CTL_CARDREC])
    for ($seen = 0; $seen -lt $count; $seen += $received) {
        $limit = [Math]::Min(50, $count - $seen)
        $batch = [System.Collections.Generic.List[object]]::new()
        for ($index = 0; $index -lt $limit; $index++) {
            $record = [NetSDKCS.NET_RECORDSET_ACCESS_CTL_CARDREC]::new()
            $record.dwSize = $size
            $batch.Add($record)
        }

        $received = 0
        $result = [NetSDKCS.NETClient]::FindNextRecord(
            $search, $limit, [ref]$received, [ref]$batch, [NetSDKCS.NET_RECORDSET_ACCESS_CTL_CARDREC], 10000
        )
        if ($result -lt 0 -or $received -lt 1 -or $received -gt $limit -or $batch.Count -lt $received) {
            throw 'Historial incompleto'
        }

        for ($index = 0; $index -lt $received; $index++) {
            $record = $batch[$index]
            if (!$record.bStatus) { continue }
            $id = if ($record.szUserIDEx) { $record.szUserIDEx } else { $record.szUserID }
            if (!$id) { continue }
            $name = if ($record.bUseCardNameEx) { $record.szCardNameEx } else { $record.szCardName }
            $records.Add([ordered]@{
                id = $id
                uid = $record.nRecNo
                name = $name
                timestamp = $record.nCreateTimeRealUTC
            })
        }
    }

    [Console]::Out.Write((ConvertTo-Json -InputObject ($records.ToArray()) -Compress))
} catch {
    [Console]::Error.WriteLine("DAHUA_SDK: No se pudo $stage.")
    exit 1
} finally {
    if ($search -ne [IntPtr]::Zero) { [void][NetSDKCS.NETClient]::FindRecordClose($search) }
    if ($login -ne [IntPtr]::Zero) { [void][NetSDKCS.NETClient]::Logout($login) }
    if ($initialized) { [NetSDKCS.NETClient]::Cleanup() }
}

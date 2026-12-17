Set fso = CreateObject("Scripting.FileSystemObject")
Set shell = CreateObject("WScript.Shell")

scriptDir = fso.GetParentFolderName(WScript.ScriptFullName)
projectRoot = fso.GetParentFolderName(fso.GetParentFolderName(scriptDir))

phpExe = "C:\xampp\php\php.exe"
If Not fso.FileExists(phpExe) Then
    phpExe = "php.exe"
End If

cmd = """" & phpExe & """ """ & projectRoot & "\artisan"" notifications:desktop-daemon --interval=15"
shell.CurrentDirectory = projectRoot
shell.Run cmd, 0, False

<#
.SYNOPSIS
  Install XenForo Skills for AI as Claude Code skills (Windows).

.DESCRIPTION
  Installs three skills into .claude\skills\:
    xenforo-addon-dev      full reference (SKILL.md, xenforo.md, docs\,
                           playbooks\, cheatsheets\, examples\)
    xenforo-debug          diagnose broken add-ons and forums
    xenforo-release-check  the gate before a zip ships
  The last two read the reference inside xenforo-addon-dev.

.PARAMETER Scope
  'User'    -> install into $HOME\.claude\skills (default)
  'Project' -> install into <ProjectDir>\.claude\skills

.PARAMETER ProjectDir
  Target project directory when -Scope Project. Defaults to the current directory.

.EXAMPLE
  .\install.ps1
  Installs the skills for the current user.

.EXAMPLE
  .\install.ps1 -Scope Project -ProjectDir C:\dev\my-xenforo-addon
  Installs the skills into that project's .claude\skills directory.
#>
[CmdletBinding()]
param(
  [ValidateSet('User', 'Project')]
  [string]$Scope = 'User',
  [string]$ProjectDir = '.'
)

$ErrorActionPreference = 'Stop'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$MainSkill = 'xenforo-addon-dev'
$ExtraSkills = @('xenforo-debug', 'xenforo-release-check')

if ($Scope -eq 'User') {
  $SkillsRoot = Join-Path $HOME '.claude\skills'
}
else {
  if (-not (Test-Path $ProjectDir)) {
    throw "Project directory does not exist: $ProjectDir"
  }
  $SkillsRoot = Join-Path (Resolve-Path $ProjectDir) '.claude\skills'
}

$Dest = Join-Path $SkillsRoot $MainSkill
Write-Host "Installing $MainSkill -> $Dest"
if (Test-Path $Dest) { Remove-Item $Dest -Recurse -Force }
New-Item -ItemType Directory -Force -Path $Dest | Out-Null

Copy-Item (Join-Path $ScriptDir "skills\$MainSkill\SKILL.md") (Join-Path $Dest 'SKILL.md') -Force
Copy-Item (Join-Path $ScriptDir 'xenforo.md')                (Join-Path $Dest 'xenforo.md') -Force
foreach ($dir in @('docs', 'playbooks', 'cheatsheets', 'examples')) {
  Copy-Item (Join-Path $ScriptDir $dir) $Dest -Recurse -Force
}

foreach ($skill in $ExtraSkills) {
  $SkillDest = Join-Path $SkillsRoot $skill
  Write-Host "Installing $skill -> $SkillDest"
  if (Test-Path $SkillDest) { Remove-Item $SkillDest -Recurse -Force }
  New-Item -ItemType Directory -Force -Path $SkillDest | Out-Null
  Copy-Item (Join-Path $ScriptDir "skills\$skill\SKILL.md") (Join-Path $SkillDest 'SKILL.md') -Force
}

Write-Host ''
Write-Host "Done. Skills installed under $SkillsRoot"
Write-Host 'Restart Claude Code so it picks up the new skills.'

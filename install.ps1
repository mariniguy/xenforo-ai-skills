<#
.SYNOPSIS
  Install XenForo Skills for AI as Claude Code skills (Windows).

.DESCRIPTION
  Installs xenforo-addon-dev (with the docs, playbooks, cheatsheets and
  examples), xenforo-debug and xenforo-release-check into .claude\skills.
  Run it again at any time to update.

  One line, no clone needed:
    irm https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.ps1 | iex

  With options:
    & ([scriptblock]::Create((irm https://raw.githubusercontent.com/mariniguy/xenforo-ai-skills/master/install.ps1))) -Scope Project

.PARAMETER Scope
  'User'    -> install into $HOME\.claude\skills (default)
  'Project' -> install into <ProjectDir>\.claude\skills

.PARAMETER ProjectDir
  Target project directory when -Scope Project. Defaults to the current directory.

.PARAMETER Uninstall
  Remove the three skills from the chosen scope.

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
  [string]$ProjectDir = '.',
  [switch]$Uninstall
)

# Runs in a child scope so that `irm ... | iex` leaves no settings behind
# in your PowerShell session.
& {
  $ErrorActionPreference = 'Stop'
  $ProgressPreference = 'SilentlyContinue'
  $Repo = 'mariniguy/xenforo-ai-skills'
  $Ref = if ($env:XF_SKILLS_REF) { $env:XF_SKILLS_REF } else { 'master' }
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

  if ($Uninstall) {
    foreach ($skill in @($MainSkill) + $ExtraSkills) {
      $path = Join-Path $SkillsRoot $skill
      if (Test-Path $path) {
        Remove-Item $path -Recurse -Force
        Write-Host "Removed $path"
      }
    }
    Write-Host 'Done. Restart Claude Code.'
    return
  }

  # Use the files next to this script when run from a clone; otherwise
  # (irm | iex) download the repository into a temporary folder.
  $Src = $null
  $Tmp = $null
  if ($PSScriptRoot -and (Test-Path (Join-Path $PSScriptRoot "skills\$MainSkill\SKILL.md"))) {
    $Src = $PSScriptRoot
  }

  try {
    if (-not $Src) {
      [Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
      $Tmp = Join-Path ([IO.Path]::GetTempPath()) ("xf-skills-" + [Guid]::NewGuid().ToString('N'))
      New-Item -ItemType Directory -Path $Tmp | Out-Null
      $Zip = Join-Path $Tmp 'repo.zip'
      Write-Host "Downloading $Repo@$Ref"
      Invoke-WebRequest -UseBasicParsing -Uri "https://codeload.github.com/$Repo/zip/$Ref" -OutFile $Zip
      Expand-Archive -Path $Zip -DestinationPath $Tmp -Force
      $Src = (Get-ChildItem $Tmp -Directory | Select-Object -First 1).FullName
      if (-not (Test-Path (Join-Path $Src "skills\$MainSkill\SKILL.md"))) {
        throw "Download did not contain the skills. Check the ref: $Ref"
      }
    }

    $Dest = Join-Path $SkillsRoot $MainSkill
    Write-Host "Installing $MainSkill -> $Dest"
    if (Test-Path $Dest) { Remove-Item $Dest -Recurse -Force }
    New-Item -ItemType Directory -Force -Path $Dest | Out-Null

    Copy-Item (Join-Path $Src "skills\$MainSkill\SKILL.md") (Join-Path $Dest 'SKILL.md') -Force
    Copy-Item (Join-Path $Src 'xenforo.md') (Join-Path $Dest 'xenforo.md') -Force
    foreach ($dir in @('docs', 'playbooks', 'cheatsheets', 'examples')) {
      Copy-Item (Join-Path $Src $dir) $Dest -Recurse -Force
    }
    New-Item -ItemType Directory -Force -Path (Join-Path $Dest 'scripts') | Out-Null
    Copy-Item (Join-Path $Src 'scripts\validate_addon.php') (Join-Path $Dest 'scripts\validate_addon.php') -Force

    foreach ($skill in $ExtraSkills) {
      $SkillDest = Join-Path $SkillsRoot $skill
      Write-Host "Installing $skill -> $SkillDest"
      if (Test-Path $SkillDest) { Remove-Item $SkillDest -Recurse -Force }
      New-Item -ItemType Directory -Force -Path $SkillDest | Out-Null
      Copy-Item (Join-Path $Src "skills\$skill\SKILL.md") (Join-Path $SkillDest 'SKILL.md') -Force
    }

    $docs = @(Get-ChildItem (Join-Path $Dest 'docs') -Filter *.md).Count
    $playbooks = @(Get-ChildItem (Join-Path $Dest 'playbooks') -Filter *.md).Count
    Write-Host ''
    Write-Host "Done: 3 skills, $docs docs, $playbooks playbook files in $SkillsRoot"
    Write-Host 'Restart Claude Code so it picks up the new skills.'
  }
  finally {
    if ($Tmp -and (Test-Path $Tmp)) { Remove-Item $Tmp -Recurse -Force }
  }
}

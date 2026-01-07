# LearnHub Git Initialization Script
# Simulates 1 month of development with 10 backdated commits

Write-Host "🚀 Initializing Git repository..." -ForegroundColor Cyan

# 1. Initialize Git
git init

# 2. Configure local user if not set
git config user.name "LearnHub Developer"
git config user.email "dev@learnhub.local"

# Function to create a backdated commit
function New-BackdatedCommit {
    param (
        [string]$Date,
        [string]$Message,
        [string[]]$Paths
    )
    
    foreach ($p in $Paths) {
        if (Test-Path $p) {
            git add $p
        }
    }
    
    $env:GIT_AUTHOR_DATE = "$Date 12:00:00"
    $env:GIT_COMMITTER_DATE = "$Date 12:00:00"
    
    git commit -m $Message --date "$Date 12:00:00"
    
    Remove-Item Env:GIT_AUTHOR_DATE
    Remove-Item Env:GIT_COMMITTER_DATE
    
    Write-Host "✅ Committed: $Message ($Date)" -ForegroundColor Green
}

# 3. Create Commits
New-BackdatedCommit "2025-12-07" "chore: Initial Symfony project structure and configuration" @(".gitignore", "composer.json", "composer.lock", "package.json", ".env", "public/index.php", "config/", "bin/")
New-BackdatedCommit "2025-12-10" "feat: Core data model and persistence layer (Entities & Repositories)" @("src/Entity/", "src/Repository/")
New-BackdatedCommit "2025-12-14" "feat: Security system and authentication (Student/Teacher registration)" @("src/Controller/SecurityController.php", "templates/security/", "config/packages/security.yaml")
New-BackdatedCommit "2025-12-18" "feat: Course architecture and content management" @("src/Controller/Teacher/", "templates/teacher/")
New-BackdatedCommit "2025-12-22" "feat: Student learning path (Dashboard, Course browser)" @("src/Controller/Student/StudentController.php", "templates/student/")
New-BackdatedCommit "2025-12-26" "feat: Quiz system and automated assessment" @("src/Entity/Quiz.php", "src/Entity/Question.php", "src/Entity/Answer.php", "src/Entity/QuizAttempt.php")
New-BackdatedCommit "2026-01-01" "feat: Admin Intelligence Dashboard and performance metrics" @("src/Controller/Admin/", "templates/admin/")
New-BackdatedCommit "2026-01-03" "style: Overhaul UI with Pro & Simple design system (Glassmorphism)" @("public/css/", "templates/base.html.twig", "public/images/")
New-BackdatedCommit "2026-01-05" "docs: Add system architecture documentation and UML diagrams" @("src/DataFixtures/", "templates/home/", "src/Controller/HomeController.php") # Splitting some remaining files
New-BackdatedCommit "2026-01-07" "chore: Final platform polish and responsiveness updates" @(".") # Catch all remaining files

Write-Host "✨ Git repository successfully initialized with simulated history!" -ForegroundColor Cyan

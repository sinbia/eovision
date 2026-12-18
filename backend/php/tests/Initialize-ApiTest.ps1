# EOVISION Chronicle - API test session initializer
# Dot-source this file in the VS Code PowerShell terminal:
#   . .\tests\Initialize-ApiTest.ps1
# No passwords or session cookies are stored on disk.

param(
    [string]$ServerUrl = 'http://localhost:8080',
    [string]$LoginId = 'demo_chronicle'
)

# Clear stale state. A failed login must not leave a previous
# server/session available for an accidental write.
$baseUrl = $null
$session = $null
$chronicleSession = $null
$csrfToken = $null
$csrfHeaders = $null
$apiTestState = $null

$apiTestState = & {
    param(
        [string]$Url,
        [string]$UserLoginId
    )

    $Url = $Url.TrimEnd('/')
    $uri = [uri]$Url

    if (
        -not $uri.IsAbsoluteUri -or
        $uri.Scheme -notin @('http', 'https') -or
        $uri.UserInfo -or
        $uri.Query -or
        $uri.Fragment
    ) {
        throw 'ServerUrl must be a valid HTTP/HTTPS API base URL.'
    }

    Write-Host "API target: $Url" -ForegroundColor Cyan

    $webSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession

    # 1. Start a session and obtain the pre-login CSRF token.
    $csrfResponse = Invoke-RestMethod `
        -Uri "$Url/api/auth/csrf" `
        -Method Get `
        -WebSession $webSession `
        -ErrorAction Stop

    if (
        $csrfResponse.success -ne $true -or
        [string]::IsNullOrWhiteSpace([string]$csrfResponse.data.csrfToken)
    ) {
        throw 'Could not obtain the CSRF token.'
    }

    $token = [string]$csrfResponse.data.csrfToken

    # 2. Prompt for the password without displaying or storing it.
    $securePassword = Read-Host "Password for $UserLoginId" -AsSecureString

    try {
        $credential = [System.Management.Automation.PSCredential]::new(
            $UserLoginId,
            $securePassword
        )

        $loginBody = @{
            loginId  = $UserLoginId
            password = $credential.GetNetworkCredential().Password
        } | ConvertTo-Json -Compress

        $loginResponse = Invoke-RestMethod `
            -Uri "$Url/api/auth/login" `
            -Method Post `
            -ContentType 'application/json; charset=utf-8' `
            -Headers @{ 'X-CSRF-Token' = $token } `
            -Body $loginBody `
            -WebSession $webSession `
            -ErrorAction Stop
    }
    finally {
        Remove-Variable -Name loginBody, credential -ErrorAction SilentlyContinue
        if ($null -ne $securePassword) {
            $securePassword.Dispose()
        }
    }

    if ($loginResponse.success -ne $true) {
        throw "Login failed: $($loginResponse.code)"
    }

    # 3. Use the refreshed token after session regeneration.
    if (-not [string]::IsNullOrWhiteSpace([string]$loginResponse.data.csrfToken)) {
        $token = [string]$loginResponse.data.csrfToken
    }
    else {
        $csrfResponse = Invoke-RestMethod `
            -Uri "$Url/api/auth/csrf" `
            -Method Get `
            -WebSession $webSession `
            -ErrorAction Stop

        if (
            $csrfResponse.success -ne $true -or
            [string]::IsNullOrWhiteSpace([string]$csrfResponse.data.csrfToken)
        ) {
            throw 'Could not obtain the post-login CSRF token.'
        }

        $token = [string]$csrfResponse.data.csrfToken
    }

    # 4. Verify the login with the same WebRequestSession.
    $checkResponse = Invoke-RestMethod `
        -Uri "$Url/api/auth/check" `
        -Method Get `
        -WebSession $webSession `
        -ErrorAction Stop

    if (
        $checkResponse.success -ne $true -or
        $checkResponse.data.authenticated -ne $true
    ) {
        throw 'Login session verification failed.'
    }

    [PSCustomObject]@{
        BaseUrl   = $Url
        Session   = $webSession
        CsrfToken = $token
    }
} $ServerUrl $LoginId

# Export variables to the current shell when dot-sourced.
if (
    $null -eq $apiTestState -or
    -not $apiTestState.Session -or
    -not $apiTestState.CsrfToken
) {
    throw 'API test session initialization failed.'
}

$baseUrl = $apiTestState.BaseUrl
$session = $apiTestState.Session
$chronicleSession = $session
$csrfToken = $apiTestState.CsrfToken
$csrfHeaders = @{ 'X-CSRF-Token' = $csrfToken }

Remove-Variable -Name apiTestState -ErrorAction SilentlyContinue

# Optional convenience function. It uses the session and token
# prepared above. It does not automatically retry failed writes.
function Invoke-ChronicleApi {
    param(
        [Parameter(Mandatory = $true)]
        [ValidateSet('GET', 'POST', 'PUT', 'DELETE')]
        [string]$Method,

        [Parameter(Mandatory = $true)]
        [ValidatePattern('^/api/')]
        [string]$Path,

        [object]$Body
    )

    if (-not $baseUrl -or -not $session) {
        throw 'Run Initialize-ApiTest.ps1 again in this terminal.'
    }

    $request = @{
        Uri         = "$baseUrl$Path"
        Method      = $Method
        WebSession  = $session
        ErrorAction = 'Stop'
    }

    if ($Method -ne 'GET') {
        if (-not $csrfToken) {
            throw 'CSRF token missing. Initialize the test session again.'
        }

        $request.Headers = @{
            'X-CSRF-Token' = $csrfToken
        }
    }

    if ($PSBoundParameters.ContainsKey('Body')) {
        $request.ContentType = 'application/json; charset=utf-8'
        $request.Body = ConvertTo-Json -InputObject $Body -Depth 10 -Compress
    }

    Invoke-RestMethod @request
}

Write-Host 'Login verified. API test session is ready.' -ForegroundColor Green
Write-Host 'Example: Invoke-ChronicleApi -Method GET -Path /api/families/1/transactions'

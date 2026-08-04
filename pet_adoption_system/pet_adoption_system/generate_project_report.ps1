$reportPath = Join-Path $PSScriptRoot 'Pet_Adoption_System_Project_Report.pdf'

# A deliberately dependency-free PDF generator for the project report.
$pages = @(
@(
  'PET ADOPTION SYSTEM',
  'Project Architecture and End-to-End Workflow Report',
  '',
  'Scope',
  'This report documents the implemented web application in this repository: its architecture, technologies, database model, user and administrator flows, setup process, and operational considerations.',
  '',
  'Executive summary',
  'Pet Adoption System is a traditional server-rendered web application for listing pets, accepting adoption requests, and allowing staff to oversee requests and pet availability. PHP pages render HTML on the server, MySQL persists the data, and Bootstrap/CSS/JavaScript provide the browser interface.',
  '',
  'The application has two authenticated roles:',
  '- Adopters can register, sign in, browse available pets, submit one adoption request per pet, view request status, and update profile details.',
  '- Administrators can view operational statistics, search and filter pets/adoptions, change adoption statuses, and toggle pet availability and registration tracking.',
  '',
  'Runtime shape',
  'Browser -> Apache/PHP -> PDO -> MySQL',
  '             |',
  '             +-> local CSS, JavaScript, and pet image assets',
  '',
  'The application is designed for a local XAMPP installation and is accessed through Apache at http://localhost/pet_adoption_system.'
),
@(
  '1. Technology Stack and Architecture',
  '',
  'Backend and runtime',
  '- PHP (requires PHP 7.4 or later according to SETUP.md) runs the route/page scripts.',
  '- PDO is used for MySQL access with utf8mb4, exception mode, associative fetches, and native prepared statements.',
  '- PHP sessions retain user or administrator identity between requests.',
  '- Apache and MySQL are supplied by XAMPP (or a comparable LAMP/WAMP stack).',
  '',
  'Frontend',
  '- Server-rendered HTML5 pages.',
  '- Bootstrap 5.1.3 loaded from the jsDelivr CDN for responsive layout and components.',
  '- Font Awesome loaded from CDN for icons.',
  '- assets/css/style.css provides custom visual styling; assets/js/script.js adds UI helpers such as validation, filters, loading states, toasts, and AJAX utilities.',
  '- Local JPEG images are stored under assets/images/dog and assets/images/cat.',
  '',
  'Application organization',
  '- index.php: public home page with featured available pets and summary statistics.',
  '- config/database.php: central PDO connection factory and global $pdo connection.',
  '- includes/: shared header, footer, session/auth helpers, security helpers, formatting, flash messages, and image helpers.',
  '- auth/: registration, user login, administrator login, and logout routes.',
  '- user/: adopter dashboard, pet catalogue/details, adoption request form, and profile update handler.',
  '- admin/: dashboard, pet management, adoption management, and a status-update endpoint.',
  '- database/schema.sql: DDL, sample records, and indexes. There is no migration framework or automated test suite in the repository.',
  '',
  'Build model',
  'There is no compilation, bundling, Composer dependency manifest, or Node build step. Source files are deployed directly to the Apache document root; browser CDN assets load at request time.'
),
@(
  '2. Data Model and Key Relationships',
  '',
  'users',
  'Regular adopter accounts: username, email, password hash, full name, phone, address, and timestamps. Username and email are unique.',
  '',
  'admin',
  'Separate administrator accounts: username, email, password, full name, and creation time.',
  '',
  'pets',
  'Pet catalogue: identity and animal data (species, breed, age in months, gender, size, colour, description, health and vaccination status), image path, availability, registration flag, and timestamps.',
  '',
  'adoptions',
  'Connects a user to a pet. It records request time, status (Pending, Confirmed, Completed, or Cancelled), store-visit flag, and notes. user_id and pet_id have foreign keys with ON DELETE CASCADE.',
  '',
  'store_info',
  'Adoption-centre contact details and opening hours. Pet detail/adoption pages read the first row.',
  '',
  'Relationship map',
  'users (1) ----< adoptions >---- (1) pets',
  '                         ',
  'admin is a separate authentication domain; store_info is reference data.',
  '',
  'Performance and seed data',
  'The schema creates indexes on pet species, availability and registration plus adoption user, pet, and status fields. It seeds 12 pets (six dogs and six cats), one adoption centre, and an admin account. Pet image paths point to bundled local JPEGs.'
),
@(
  '3. End-to-End Adopter Workflow',
  '',
  '1. Discover',
  'A visitor opens index.php. The page queries up to six available pets and calculates totals for pets, available pets, registered pets, and completed adoptions. The shared header supplies navigation based on session/area.',
  '',
  '2. Register and authenticate',
  'auth/register.php validates a CSRF token, required fields, email format, password length (6+), password confirmation, and duplicate username/email. It stores the user password with password_hash(). auth/login.php accepts username or email and uses password_verify(); on success it writes user_id and username into the session.',
  '',
  '3. Browse and inspect pets',
  'user/pets.php always limits results to is_available = 1. Visitors can filter by species, size, age range, and a name/breed/description search. user/pet_details.php obtains one available pet by id and shows its care information plus centre details.',
  '',
  '4. Start an adoption',
  'user/adopt.php requires a user session. It verifies the pet exists and is currently available, rejects a non-cancelled request by the same user for that pet, and displays a form with the adopter and centre context.',
  '',
  '5. Submit request',
  'On a valid CSRF-protected POST, the code starts a database transaction, inserts an adoptions row with status Pending and optional notes, updates pets.is_available to 0, then commits. Failure rolls the transaction back and displays a generic error.',
  '',
  '6. Track account activity',
  'user/dashboard.php joins the user requests to pets, calculates status counts, renders request history/status, and lets the user submit profile changes through user/update_profile.php. Logout destroys session state and returns to the home page.',
  '',
  'Result',
  'A submitted request immediately removes the pet from the public catalogue. Subsequent admin handling determines the recorded request status.'
),
@(
  '4. End-to-End Administrator Workflow',
  '',
  '1. Administrator login',
  'auth/admin_login.php has a separate session domain: admin_id and admin_username. Protected administration routes call requireAdminLogin(), which redirects unauthenticated requests to the admin login page.',
  '',
  '2. Operational overview',
  'admin/dashboard.php displays aggregate metrics, recent adoption requests, and pending pet/request information. It provides route-level actions for managing the workflow.',
  '',
  '3. Manage pets',
  'admin/pets.php lists all pets and supports filtering by availability or registration state plus text search. Its POST handler can mark a pet sold/unavailable, return it to available, or toggle its is_registered flag. Browser confirmation dialogs populate a hidden POST form.',
  '',
  '4. Manage adoption records',
  'admin/adoptions.php joins adoption records with adopter contact/profile data and pet details. Staff can filter/search records and choose Pending, Confirmed, Completed, or Cancelled through a hidden POST form.',
  '',
  '5. Alternate status endpoint',
  'admin/update_adoption.php accepts id and status in the query string, validates the status, updates the adoption record, marks the pet unavailable when Completed, and returns it to available when Cancelled. It redirects back to the admin dashboard with a flash message.',
  '',
  'Important implementation note',
  'The POST handler in admin/adoptions.php updates only the adoption status; it does not synchronize pets.is_available. The separate update_adoption.php endpoint does synchronize availability for Completed/Cancelled. This is an implementation inconsistency worth resolving before production use.',
  '',
  'Status lifecycle',
  'Pending -> Confirmed -> Completed',
  '              |',
  '              +-> Cancelled (the alternate endpoint reopens pet availability)'
),
@(
  '5. Request Processing, Security, and Constraints',
  '',
  'Common request lifecycle',
  '1. A PHP route loads config/database.php and includes/functions.php.',
  '2. The database include creates the PDO connection; the functions include starts a session if needed.',
  '3. Protected route checks enforce a user or administrator session.',
  '4. The route reads GET/POST data, sanitizes/validates relevant values, and uses prepared statements for database operations.',
  '5. It either renders an HTML page using shared header/footer or redirects after a state change with a flash message.',
  '',
  'Security measures present',
  '- CSRF token generation/verification is used on registration, user login, admin login, and adoption submission.',
  '- User password storage uses password_hash() and authentication uses password_verify().',
  '- PDO prepared statements are used throughout inspected database queries.',
  '- User-facing output is generally escaped with htmlspecialchars().',
  '- Session-based requireLogin() and requireAdminLogin() helpers protect role-specific pages.',
  '- The adoption write uses a database transaction, keeping the new request and availability change atomic.',
  '',
  'Security/production findings',
  '- The seeded admin password is plaintext (admin123) and admin login compares plaintext values. Admin passwords should be migrated to password_hash()/password_verify() and the default credential removed.',
  '- Database host, username, and empty password are hard-coded for local XAMPP. Move production secrets to environment-specific configuration.',
  '- Admin pet/adoption state-changing POSTs shown in admin/pets.php and admin/adoptions.php do not include CSRF validation. Add CSRF tokens and checks.',
  '- update_adoption.php changes state via GET; convert it to CSRF-protected POST.',
  '- Login redirects accept a redirect query parameter without a visible allow-list; validate it to avoid open redirects.',
  '- Use HTTPS, secure session cookie settings, error logging without exposing exceptions, least-privilege database credentials, backups, and audit history in production.',
  '',
  'Functional constraint',
  'A pet becomes unavailable as soon as a request is submitted, before staff confirmation. This enforces exclusivity but means one pending request blocks all other adopters.'
),
@(
  '6. Installation, Startup, and Deployment',
  '',
  'Local installation (implemented project expectation)',
  '1. Install XAMPP and start Apache and MySQL.',
  '2. Place the inner pet_adoption_system folder under the Apache htdocs directory.',
  '3. Create a MySQL database named pet_adoption_system.',
  '4. Import database/schema.sql using phpMyAdmin or the MySQL client. The script creates tables, indexes, and sample data.',
  '5. Confirm config/database.php matches the local MySQL host, user, password, and database name.',
  '6. Browse to http://localhost/pet_adoption_system/.',
  '',
  'Verification checklist',
  '- Home page shows featured pets and totals.',
  '- Register a new user, sign in, and confirm the user dashboard opens.',
  '- Browse/filter pets, open a pet detail page, and submit one adoption request.',
  '- Confirm the pet disappears from the available catalogue and the request appears in the user dashboard.',
  '- Sign in as an administrator and verify the request is visible, searchable, and status-changeable.',
  '',
  'Deployment approach',
  'Copy PHP source and assets to a PHP-enabled web server, create/import the MySQL schema, configure production credentials, grant the web account only required database permissions, set correct web-server file permissions, configure HTTPS, and replace all default credentials. Because there is no build pipeline, deployment is principally configuration plus copying source files; cache/CDN availability affects Bootstrap and icon delivery.',
  '',
  'Conclusion',
  'The repository implements a clear two-role adoption workflow using a small PHP/PDO/MySQL codebase. Its core path is complete from public discovery through request creation and staff administration. Production readiness would benefit most from consolidating status/availability updates and closing the identified credential, CSRF, and GET-mutation gaps.',
  '',
  'Report basis: source files and documentation in this repository, including README.md, SETUP.md, database/schema.sql, config/database.php, includes/, auth/, user/, admin/, and assets/.'
)
)

function Escape-PdfText([string]$text) {
    return $text.Replace('\', '\\').Replace('(', '\(').Replace(')', '\)')
}

$objects = New-Object System.Collections.Generic.List[string]
$objects.Add('<< /Type /Catalog /Pages 2 0 R >>')
$objects.Add('<< /Type /Pages /Kids [] /Count 0 >>')
$objects.Add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>')
$objects.Add('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>')
$pageRefs = New-Object System.Collections.Generic.List[string]

foreach ($pageLines in $pages) {
    $content = New-Object System.Text.StringBuilder
    [void]$content.Append("BT`n")
    $y = 760
    foreach ($line in $pageLines) {
        $font = if ($line -match '^(PET ADOPTION SYSTEM|[1-6]\. |Scope$|Executive summary$|Runtime shape$|Backend and runtime$|Frontend$|Application organization$|Build model$|users$|admin$|pets$|adoptions$|store_info$|Relationship map$|Performance and seed data$|[1-6]\. (Discover|Register and authenticate|Browse and inspect pets|Start an adoption|Submit request|Track account activity|Result|Administrator login|Operational overview|Manage pets|Manage adoption records|Alternate status endpoint|Important implementation note|Status lifecycle)|Common request lifecycle$|Security measures present$|Security/production findings$|Functional constraint$|Local installation \(implemented project expectation\)$|Verification checklist$|Deployment approach$|Conclusion$)') { '/F2 13 Tf' } else { '/F1 10 Tf' }
        [void]$content.Append("$font`n")
        [void]$content.Append("1 0 0 1 54 $y Tm ($(Escape-PdfText $line)) Tj`n")
        $y -= if ($line -eq '') { 9 } elseif ($font -like '/F2*') { 18 } else { 14 }
    }
    [void]$content.Append("ET")
    $contentObject = $objects.Count + 1
    $stream = $content.ToString()
    $objects.Add("<< /Length $([System.Text.Encoding]::ASCII.GetByteCount($stream)) >>`nstream`n$stream`nendstream")
    $pageObject = $objects.Count + 1
    $objects.Add("<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contentObject 0 R >>")
    $pageRefs.Add("$pageObject 0 R")
}
$objects[1] = "<< /Type /Pages /Kids [$($pageRefs -join ' ')] /Count $($pageRefs.Count) >>"

$encoding = [System.Text.Encoding]::ASCII
$pdf = New-Object System.Text.StringBuilder
[void]$pdf.Append("%PDF-1.4`n")
$offsets = New-Object System.Collections.Generic.List[int]
for ($i = 0; $i -lt $objects.Count; $i++) {
    $offsets.Add($encoding.GetByteCount($pdf.ToString()))
    [void]$pdf.Append("$($i + 1) 0 obj`n$($objects[$i])`nendobj`n")
}
$xref = $encoding.GetByteCount($pdf.ToString())
[void]$pdf.Append("xref`n0 $($objects.Count + 1)`n0000000000 65535 f `n")
foreach ($offset in $offsets) { [void]$pdf.Append(('{0:D10} 00000 n ' -f $offset) + "`n") }
[void]$pdf.Append("trailer`n<< /Size $($objects.Count + 1) /Root 1 0 R >>`nstartxref`n$xref`n%%EOF")
[System.IO.File]::WriteAllText($reportPath, $pdf.ToString(), $encoding)
Write-Output "Created $reportPath"

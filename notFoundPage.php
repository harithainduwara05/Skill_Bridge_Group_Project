<?php
http_response_code(404);
require_once __DIR__.'/Session/Session.php';
$role=current_user()['role'] ??null;
$baseUrl = $GLOBALS['BASE_URL'] ?? '';
?>
<html>
    <head>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($baseUrl) ?>/Assets/Images/logo.png" />
        <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl) ?>/Assets/CSS/index.css" />
    </head>
    <body class='notfound'>
        <h1>404</h1>
        <h2>Oops! Not Found</h2>
        <p>The Page you're looking for doesn't exits or has been moved.</p>
        <div class="nfButton">
            <button onclick="task()">Goto Dashbord</button>
        </div>
        
    </body>
    <script>
        const role="<?php echo $role ?? '';?>";
        const baseUrl = <?php echo json_encode($baseUrl); ?>;
        const task = () => {
            switch(role){
                case 'admin':
                    window.location.href=baseUrl + '/Functions/Admin/dashboard.php';
                    break;
                case 'organization':
                    window.location.href=baseUrl + '/Functions/Organization/dashboard.php';
                    break;
                case 'company':
                    window.location.href=baseUrl + '/Functions/Company/dashboard.php';
                    break;
                case 'student':
                    window.location.href=baseUrl + '/Functions/Student/dashboard.php';
                    break;
                default:
                    window.location.href=baseUrl + '/index.php';
                    break;
            }

        };
    </script>

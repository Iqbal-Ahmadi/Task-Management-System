<?php
session_start();
require_once "requestedfile.php";

// Redirect if user is already logged in
if (isset($_SESSION['userid']) && isset($_SESSION['samaccount'])) {
    redirect("adm/index.php");
}

$approvalPending = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username']) && isset($_POST['password'])) {
    $userid = strtolower($_POST['username']);

    // Database connection
    $link = mysqli_connect("localhost", "root", "Pass@Ea_1928kabul", "opcom");
    if ($link === false) {
        die("ERROR: Could not connect. " . mysqli_connect_error());
    }
	
	
	

    // Query to fetch user details
    $sql1 = "SELECT * FROM registered_users WHERE user_id = ?";
    $stmt = $link->prepare($sql1);
    $stmt->bind_param("s", $userid);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        // LDAP Authentication
        $adServer = "ldap://etisalat.af";
        $ldap = ldap_connect($adServer);
        $username = $_POST['username'];
        $password = $_POST['password'];
        $ldaprdn = 'ETISALAT' . "\\" . $username;

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        $bind = @ldap_bind($ldap, $ldaprdn, $password);

        if ($bind) {
            // Fetch additional user info from LDAP
            $filter = "(sAMAccountName=$username)";
            $result = ldap_search($ldap, "dc=ETISALAT,dc=AF", $filter);
            $info = ldap_get_entries($ldap, $result);
            
            if ($info["count"] > 0) {
                $_SESSION['name'] = $info[0]["givenname"][0] . " " . $info[0]["sn"][0];
                $_SESSION['employeeid'] = $info[0]["employeeid"][0];
                $_SESSION['email'] = $info[0]["mail"][0];
                $_SESSION['title'] = $info[0]["title"][0];
                $_SESSION['department'] = $info[0]["department"][0];
                $_SESSION['userid'] = $info[0]["samaccountname"][0];
                $_SESSION['samaccount'] = $password;
				redirect("adm/index.php");

                // Step 1: Initialize RSA Authentication
                $initializeData = [
                    "subjectName" => $username . "@etisalat.af",
                    "assurancePolicyId" => "BulkSMS",
                    "clientId" => "OpCom",
                    "context" => [
                        "authnAttemptId" => "",
                        "messageId" => uniqid(), // Generate a unique messageId
                        "inResponseTo" => ""
                    ]
                ];

                $ch = curl_init('https://etisalat-af.auth-eu.securid.com:443/mfa/v1_1/authn/initialize');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Client-key: 4ac087ba8835d7a1d4440c2ba8f86fe7d5b09b50'
                ]);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($initializeData));

                $response = curl_exec($ch);
                curl_close($ch);

                $responseArray = json_decode($response, true);

                if (isset($responseArray['attemptResponseCode']) && $responseArray['attemptResponseCode'] === 'CHALLENGE') {
                    // Save the context for Step 2
                    $_SESSION['authnAttemptId'] = $responseArray['context']['authnAttemptId'];
                    $_SESSION['messageId'] = $responseArray['context']['messageId'];
                    $_SESSION['username'] = $username;

                    // Step 2: Trigger RSA Approval (Send Notification)
                    $verifyData = [
                        "subjectCredentials" => [
                            [
                                "methodId" => "APPROVE",
                                "collectedInputs" => []
                            ]
                        ],
                        "context" => [
                            "authnAttemptId" => $_SESSION['authnAttemptId'],
                            "messageId" => uniqid(),  // New unique messageId
                            "inResponseTo" => $_SESSION['messageId']
                        ]
                    ];

                    $ch = curl_init('https://etisalat-af.auth-eu.securid.com:443/mfa/v1_1/authn/verify');
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Content-Type: application/json',
                        'Client-key: 4ac087ba8835d7a1d4440c2ba8f86fe7d5b09b50'
                    ]);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($verifyData));

                    $verifyResponse = curl_exec($ch);
                    curl_close($ch);

                    $verifyResponseArray = json_decode($verifyResponse, true);

                    if (isset($verifyResponseArray['attemptResponseCode']) && $verifyResponseArray['attemptResponseCode'] === 'CHALLENGE') {
                        // Save the necessary data for Step 3
                        $_SESSION['referenceId'] = $verifyResponseArray['challengeMethods']['challenges'][0]['requiredMethods'][0]['versions'][0]['referenceId'];
                        $_SESSION['messageId2'] = $verifyResponseArray['context']['messageId'];
                        $approvalPending = true; // Flag to indicate RSA approval is pending
                    } else {
                        echo 'Failed to verify RSA authentication. Please try again.';
                    }
                } else {
                    echo 'Failed to initiate RSA authentication.';
                }
            } else {
                echo 'LDAP authentication failed. No user found.';
            }
        } else {
            $msg1 = "The Username or Password you have entered is invalid. Please enter a valid username and password.";
            echo '<br /><div class="alert alert-danger">' . $msg1 . '<br /></div>';
        }
    } else {
        $msg = "You Are Not Eligible To Login";
        echo '<br /><div class="alert alert-danger"><strong>Whoops! </strong>' . $msg . '<br /></div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <title>EA Compliance Weekly Update</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta content="" name="description"/>
    <meta content="" name="author"/>
    <link href="http://fonts.googleapis.com/css?family=Open+Sans:400,300,600,700&subset=all" rel="stylesheet" type="text/css"/>
    <link href="assets/global/plugins/font-awesome/css/font-awesome.min.css" rel="stylesheet" type="text/css"/>
    <link href="assets/global/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css"/>
    <link href="assets/global/plugins/select2/select2.css" rel="stylesheet" type="text/css"/>
    <link href="assets/admin/pages/css/login-soft.css" rel="stylesheet" type="text/css"/>
    <link href="assets/global/css/components.css" id="style_components" rel="stylesheet" type="text/css"/>
    <link href="assets/global/css/plugins.css" rel="stylesheet" type="text/css"/>
    <link href="assets/admin/layout/css/layout.css" rel="stylesheet" type="text/css"/>
    <link id="style_color" href="assets/admin/layout/css/themes/darkblue.css" rel="stylesheet" type="text/css"/>
    <link href="assets/admin/layout/css/custom.css" rel="stylesheet" type="text/css"/>
    <link rel="shortcut icon" href="favicon.ico"/>
    <link href="font/style.css" rel="stylesheet" type="text/css"/>
    <script src="assets/global/plugins/jquery.min.js" type="text/javascript"></script>
</head>
<body class="login">
<div class="logo">
    <a href="#">
        <img src="etlogo.png" alt=""/>
    </a>
</div>
<div class="menu-toggler sidebar-toggler"></div>
<div class="content">
    <?php if ($approvalPending): ?>
        <h3 class="form-title" style="text-align: center">Compliance Task Management System</h3>
        <div class="alert alert-info">
            Please approve the RSA request on your mobile app to login.
        </div>
        <script type="text/javascript">
            // Polling to check if the approval has been granted
            setInterval(function() {
                $.post("verify.php", function(data) {
                    if (data === "approved") {
                        window.location.href = "adm/index.php";
                    }
                });
            }, 5000); // Check every 5 seconds
        </script>
    <?php else: ?>
        <form class="login-form" role="form" action="index.php" method="post">
            <h3 class="form-title" style="text-align: center">OpCom Portal</h3>
            <div class="alert alert-danger display-hide">
                <button class="close" data-close="alert"></button>
                <span>Enter any username and password.</span>
            </div>
            <div class="form-group">
                <label class="control-label visible-ie8 visible-ie9">Username</label>
                <div class="input-icon">
                    <i class="fa fa-user"></i>
                    <input class="form-control placeholder-no-fix" id="username" type="text" name="username" autocomplete="off" placeholder="Enter Userid With @etisalat.af"/>
                </div>
            </div>
            <div class="form-group">
                <label class="control-label visible-ie8 visible-ie9">Password</label>
                <div class="input-icon">
                    <i class="fa fa-lock"></i>
                    <input class="form-control placeholder-no-fix" id="password" type="password" name="password" autocomplete="off" placeholder="Password"/>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" style="background-color: #719e19; color: white" class="btn pull-right">
                    Login<i class="m-icon-swapright m-icon-white" style="margin-left: 5px"></i>
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
<div class="copyright">
    &copy; <?php echo date("Y")?> - Etisalat Afghanistan <br> IT Application Development Department.
</div>
<script src="assets/global/plugins/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
<script src="assets/global/plugins/jquery-validation/js/jquery.validate.min.js" type="text/javascript"></script>
<script src="assets/global/plugins/backstretch/jquery.backstretch.min.js" type="text/javascript"></script>
<script type="text/javascript" src="assets/global/plugins/select2/select2.min.js"></script>
<script src="assets/global/scripts/metronic.js" type="text/javascript"></script>
<script src="assets/admin/layout/scripts/layout.js" type="text/javascript"></script>
<script src="assets/admin/layout/scripts/demo.js" type="text/javascript"></script>
<script src="assets/admin/pages/scripts/login-soft.js" type="text/javascript"></script>
<script>
jQuery(document).ready(function() {     
    Metronic.init();
    Layout.init();
    Login.init();
    Demo.init();
    $.backstretch([
        "assets/admin/pages/media/bg/1.jpg",
        "assets/admin/pages/media/bg/2.jpg",
        "assets/admin/pages/media/bg/3.jpg",
        "assets/admin/pages/media/bg/4.jpg"
    ], {
        fade: 1000,
        duration: 8000
    });
});
</script>
</body>
</html>

<?php session_start();
require_once "requestedfile.php";
if (isset($_SESSION['userid']) && isset($_SESSION['samaccount'])) {
    redirect("adm/index.php");
}
?>
<?php

    if (isset($_POST['username']) && isset($_POST['password'])) {

        $adServer = "ldap://etisalat.af";

        $ldap = ldap_connect($adServer);
        $username = $_POST['username'];
        $password = $_POST['password'];

        $ldaprdn = 'ETISALAT' . "\\" . $username;

        ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

        $bind = @ldap_bind($ldap, $ldaprdn, $password);


        if ($bind) {
		echo "hello";
            $filter = "(sAMAccountName=$username)";
            $result = ldap_search($ldap, "dc=ETISALAT,dc=AF", $filter);
            ldap_sort($ldap, $result, "sn");
            $info = ldap_get_entries($ldap, $result);
            $userid = strtolower($_POST['username']);
            $servername = "localhost";
            $username = "root";
            $password = "";
            $dbname = "opcom";
            $conn = mysqli_connect($servername, $username, $password, $dbname);
            if (!$conn) {
                die("Connection failed: " . mysqli_connect_error());
            }
            $sql1 = "SELECT * FROM registered_users where user_id ='$userid'";

            $result1 = mysqli_query($conn, $sql1);
            $row = mysqli_fetch_assoc($result1);
            $user = $row['user_id'];
            if ($result1) {
                for ($i = 0; $i < $info["count"]; $i++) {
                if ($info['count'] > 1) {
                    echo '<br /><div class="alert alert-danger">
  <strong>Oh!</strong> An issue with your account. Contact: maebrahemi@etisalat.af<br />
</div>';
                    break;
                }

                if (@strtolower(substr($info[$i]["employeeid"][0], 0, 3)) == "nat" or @strtolower(substr($info[$i]["employeeid"][0], 0, 3)) == "int") {

                    /* echo "<p>You are accessing <strong> ". $info[$i]["givenname"][0] ." " . $info[$i]["sn"][0] ."</strong><br /> (" . $info[$i]["samaccountname"][0] .") user enabled : ". $info[$i]["msrtcsip-userenabled"][0] . "</p>\n"; */

                    $_SESSION['name'] = $info[$i]["givenname"][0] . " " . $info[$i]["sn"][0];
                    $_SESSION['employeeid'] = $info[$i]["employeeid"][0];
                    $_SESSION['email'] = $info[$i]["mail"][0];
                    $_SESSION['title'] = $info[$i]["title"][0];
                    $_SESSION['department'] = $info[$i]["department"][0];
                    $_SESSION['userenabled'] = $info[$i]["msrtcsip-userenabled"][0];
                    $_SESSION['userid'] = $info[$i]["samaccountname"][0];
                    $_SESSION['samaccount'] = $password;
                    header("Location: adm/index.php");
//                    redirect('index.php');

                } else {
                    echo '<br /><div class="alert alert-danger">
  <strong>Sorry! </strong>You are not eligible to login in portal.<br />
</div>';
                }

            }
            @ldap_close($ldap);
            }else {
                $msg = "You Are Not Eligible To Login";
                echo '<br /><div class="alert alert-danger">
  <strong>Whoops! </strong>' . $msg . '<br />
</div>';
            }
        } else {
            $msg = "The Username Or Password you have entered is invalid. Please enter a valid username and password";
            echo '<br /><div class="alert alert-danger">
  ' . $msg . '<br />
</div>';
        }
    }
    ?>

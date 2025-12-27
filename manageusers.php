<?php session_start();
require_once "login/header.php"; 
require_once "config.php"; 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!-- Meta, title, CSS, favicons, etc. -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Etisalat Afghanistan OpCom  </title>

    <!-- Bootstrap -->
    <link href="vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
  
 
    <!-- Custom Theme Style -->
    <link href="css/custom.css" rel="stylesheet">

<script>
  function getText(element) {
  var textHolder = element.options[element.selectedIndex].text
  document.getElementById("txt_holder").value = textHolder;
  }
</script>
  </head>

  <body>
    <div class="container body">
      <div class="main_container">
        

        <!-- top navigation -->
       <?php include ("default_top_nav.php"); ?>
        <!-- /top navigation -->


        <!-- page content -->
        <div class="right_col" role="main" style="margin: 0 9px 0 9px;">

<!-- content area -->
           <?php 
		   
if (isLoggedIn())
{ ?>
 
<iframe src="usermanagegridnew.php" width="800px" height="650px" scrolling="no" style="margin: auto 23%;overflow:hidden;  border:none;"></iframe>	
 
<?php } else {
	// user is not loggedin
	redirect('index.php');
}
 
		   
		   ?>
<!-- /content area -->

        </div>
        <!-- /page content -->

        <!-- footer content -->
 		 <?php include ("default_footer.php"); ?>
        <!-- /footer content -->
      </div>
    </div>



    <!-- jQuery -->
    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <!-- Bootstrap -->
    <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <!-- FastClick -->
   
  </body>
</html>
<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "farmtin";


// creating a conection
$conn=mysqli_connect($servername,$username,$password,$database);
#check connection
if(!$conn){
	die("connection failed: " . mysqli_connect_error());
}
//echo "connected successfully.";
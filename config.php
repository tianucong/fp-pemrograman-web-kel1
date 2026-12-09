<?php

$conn=mysqli_connect("localhost","root","","foodiehub");
if(!$conn){
    die("Koneksi gagal");
}
mysqli_set_charset($conn,"utf8mb4");

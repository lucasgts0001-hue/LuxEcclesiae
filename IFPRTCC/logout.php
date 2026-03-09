<?php
// logout.php
session_start();
session_destroy();
header('Location: index.php'); // volta para a tela de login
exit;

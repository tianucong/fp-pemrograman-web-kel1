<?php
require_once __DIR__ . '/../includes/auth_session.php';

logout_user();
redirect('/auth/login.php');

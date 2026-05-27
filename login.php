<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

include_once 'database.php';

$loginError = false;
if (isset($_POST['submit'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE email ='" . $email . "' AND password = '" . $password . "'";
    $result = $conn->query($sql);

    if ($result === false) {
        die("Database query failed: " . $conn->error . ". Please ensure your database tables are imported on InfinityFree.");
    }

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $_SESSION['role'] = $row['role'];
            $_SESSION['email'] = $row['email'];
        }

        // Admin users share records with the teacher table, ensure table name is lowercase for Linux servers
        $lookup_table = strtolower(($_SESSION['role'] === 'Admin') ? 'teacher' : $_SESSION['role']);
        $sql2 = "SELECT * FROM " . $lookup_table . " WHERE email ='" . $email . "'";
        $result2 = $conn->query($sql2);

        if ($result2 === false) {
            die("Database query failed: " . $conn->error . ". Missing table '" . $lookup_table . "' on InfinityFree?");
        }

        if ($result2->num_rows > 0) {
            while ($row2 = $result2->fetch_assoc()) {
                $_SESSION['user'] = $row2['fname'] . " " . $row2['lname'];

                if ($_SESSION['role'] === 'Parent') {
                    $_SESSION['uid'] = $row2['pid'];
                } else {
                    // Both Teacher and Admin use teacher table tid
                    $_SESSION['uid'] = $row2['tid'];
                }
            }
        }

        header("Location: ./");
        exit;
    } else {
        $loginError = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>TechAid | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="../img/favicon2.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="bower_components/font-awesome/css/font-awesome.min.css">

  <style>
    :root {
      --primary: #6366f1;
      --primary-hover: #4f46e5;
      --bg-gradient: radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), 
                      radial-gradient(at 50% 0%, hsla(225,39%,25%,1) 0, transparent 50%), 
                      radial-gradient(at 100% 0%, hsla(339,49%,25%,1) 0, transparent 50%);
      --glass-bg: rgba(15, 23, 42, 0.8); /* Darker, more solid background */
      --glass-border: rgba(255, 255, 255, 0.12);
      --text-main: #ffffff;
      --text-muted: #cbd5e1; /* Lighter grey for better contrast on dark bg */
      --input-bg: rgba(255, 255, 255, 0.07);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Outfit', sans-serif;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: #020617;
      background-image: var(--bg-gradient);
      overflow: hidden;
      position: relative;
    }

    /* Animated background elements */
    .blob {
      position: absolute;
      width: 600px;
      height: 600px;
      background: linear-gradient(135deg, rgba(99, 102, 241, 0.15) 0%, rgba(168, 85, 247, 0.15) 100%);
      filter: blur(100px);
      border-radius: 50%;
      z-index: -1;
      animation: float 25s infinite alternate;
    }
    .blob-1 { top: -15%; left: -10%; }
    .blob-2 { bottom: -15%; right: -10%; animation-delay: -7s; }

    @keyframes float {
      from { transform: translate(0, 0) rotate(0deg); }
      to { transform: translate(120px, 60px) rotate(30deg); }
    }

    .login-card {
      width: 100%;
      max-width: 440px;
      padding: 50px 45px;
      background: var(--glass-bg);
      backdrop-filter: blur(40px);
      -webkit-backdrop-filter: blur(40px);
      border: 1px solid var(--glass-border);
      border-radius: 28px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
      animation: slideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes slideUp {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .brand {
      text-align: center;
      margin-bottom: 45px;
    }

    .brand-logo {
      width: 68px;
      height: 68px;
      background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
      border-radius: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      font-size: 30px;
      color: white;
      box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
    }

    .brand h1 {
      font-size: 34px;
      font-weight: 700;
      color: var(--text-main);
      letter-spacing: -0.03em;
    }

    .brand p {
      color: var(--text-muted);
      font-size: 16px;
      margin-top: 6px;
      font-weight: 400;
    }

    .form-group {
      margin-bottom: 28px;
    }

    .form-group label {
      display: block;
      font-size: 14px;
      font-weight: 600;
      color: var(--text-main);
      margin-bottom: 10px;
      padding-left: 4px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      opacity: 0.9;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper i {
      position: absolute;
      left: 18px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      font-size: 20px;
      pointer-events: none;
      transition: color 0.2s;
    }

    .form-group input {
      width: 100%;
      padding: 16px 20px 16px 52px;
      background: var(--input-bg);
      border: 1px solid var(--glass-border);
      border-radius: 14px;
      color: white;
      font-size: 16px;
      transition: all 0.2s ease;
    }

    .form-group input::placeholder {
      color: rgba(255, 255, 255, 0.3);
    }

    .form-group input:focus {
      outline: none;
      background: rgba(255, 255, 255, 0.12);
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
    }

    .form-group input:focus + i {
      color: var(--primary);
    }

    .btn-login {
      width: 100%;
      padding: 16px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 14px;
      font-size: 17px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      margin-top: 10px;
      letter-spacing: 0.02em;
    }

    .btn-login:hover {
      background: var(--primary-hover);
      transform: translateY(-2px);
      box-shadow: 0 15px 30px -5px rgba(99, 102, 241, 0.4);
    }

    .btn-login:active {
      transform: translateY(0);
    }

    @media (max-width: 480px) {
      .login-card {
        padding: 40px 30px;
        margin: 20px;
        border-radius: 24px;
      }
    }
  </style>
</head>

<body>
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>

  <div class="login-card">
    <div class="brand">
      <div class="brand-logo">
        <i class="fa fa-graduation-cap"></i>
      </div>
      <h1>TechAid</h1>
      <p>Please enter your credentials</p>
    </div>

    <form method="post">
      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-wrapper">
          <input type="email" name="email" id="email" placeholder="name@example.com" required>
          <i class="fa fa-envelope-o"></i>
        </div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrapper">
          <input type="password" name="password" id="password" placeholder="••••••••" required>
          <i class="fa fa-lock"></i>
        </div>
      </div>

      <button type="submit" name="submit" value="submit" class="btn-login">
        Sign In
      </button>
    </form>
  </div>

  <link rel="stylesheet" href="css/style.css">
  <script src="js/ui-utils.js"></script>

  <?php if ($loginError): ?>
    <script>window.onload = () => Toast.show("Incorrect email or password", "error");</script>
  <?php endif; ?>

</body>

</html>
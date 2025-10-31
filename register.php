<?php require __DIR__ . '/config_mysqli.php'; require __DIR__ . '/csrf.php'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { min-height: 100vh; display:flex; align-items:center; }
    p { text-align:center; margin-top: 5px }
    .login-card { max-width: 420px; width: 100%; }
  </style>
</head>
<body class="bg-light">
  <main class="container d-flex justify-content-center">
    <div class="card shadow-sm login-card p-3 p-md-4">
      <div class="card-body">
        <h1 class="h4 mb-3 text-center">Create an Account ✨</h1>

        <?php
          session_start();
          if (!empty($_SESSION['flash'])) {
            echo '<div class="alert alert-danger py-2">'.htmlspecialchars($_SESSION['flash']).'</div>';
            unset($_SESSION['flash']);
          }
          if (!empty($_GET['ok'])) {
            echo '<div class="alert alert-success py-2">'.htmlspecialchars($_GET['ok']).'</div>';
          }
        ?>

        <form method="post" action="register_process.php" novalidate>
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">

          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" placeholder="you@example.com" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="display_name">Display Name</label>
            <input class="form-control" type="text" id="display_name" name="display_name" placeholder="Your name" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="password">Password (8–64 chars)</label>
            <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" minlength="8" maxlength="64" required>
          </div>

          <div class="mb-2">
            <label class="form-label" for="password_confirm">Confirm Password</label>
            <input class="form-control" type="password" id="password_confirm" name="password_confirm" placeholder="••••••••" minlength="8" maxlength="64" required>
          </div>

          <div class="d-grid mt-3">
            <button class="btn btn-primary" type="submit">Sign up</button>
          </div>
        </form>

        <p>Already have an account? <a href="login.php">Sign in</a></p>
        <p class="text-center text-muted mt-3 mb-0 small">Demo only — do not use weak passwords.</p>
      </div>
    </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

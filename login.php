<?php require __DIR__ . '/config_mysqli.php'; require __DIR__ . '/csrf.php'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in</title>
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
        <h1 class="h4 mb-3 text-center">Welcome 👋</h1>

        <?php if (!empty($_SESSION['flash'])): ?>
          <div class="alert alert-danger py-2"><?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash']); ?></div>
        <?php endif; ?>

        <form method="post" action="login_process.php" novalidate>
          <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrf_token()); ?>">
          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" placeholder="you@example.com" required>
          </div>
          <div class="mb-2">
            <label class="form-label d-flex justify-content-between" for="password">
              <span>Password</span>
              <a href="#" class="small text-decoration-none" onclick="alert('Ask admin to reset 🙂');return false;">Forgot?</a>
            </label>
            <input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required>
          </div>
          <div class="d-grid mt-3">
            <button class="btn btn-primary" type="submit">Sign in</button>
          </div>
        </form>
        <p>Don't have acount? <a href="register.php">Register</a></p>

        <p class="text-center text-muted mt-3 mb-0 small">Demo only — do not use weak passwords.</p>
      </div>
    </div>
        <!-- Toast container -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 1080">
      <div id="regToast" class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body fw-semibold">
            <!-- ข้อความจะถูกใส่ด้วย JS -->
          </div>
          <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    </div>

    <style>
      /* โทนสี success ให้เข้ากับ Bootstrap */
      #regToast {
        background: #eaffea;
        border-left: 6px solid #28a745 !important;
      }
    </style>

  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    // รับข้อความ success จาก PHP (ถ้ามี)
    var registeredMsg = <?php
      $msg = isset($_GET['registered']) ? $_GET['registered'] : '';
      echo json_encode($msg, JSON_UNESCAPED_UNICODE);
    ?>;

    if (registeredMsg) {
      var toastEl = document.getElementById('regToast');
      if (toastEl) {
        toastEl.querySelector('.toast-body').textContent = registeredMsg;

        // สร้าง Toast และแสดง
        var bsToast = new bootstrap.Toast(toastEl, {
          autohide: true,
          delay: 4000 // แสดง 4 วินาที
        });
        bsToast.show();
      }
    }
  });
  </script>
</body>
</html>

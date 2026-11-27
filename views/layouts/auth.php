<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Authentication — CancerCare AI') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/css/design-system.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="bg-white border-bottom py-3">
    <div class="container d-flex align-items-center justify-content-between">
      <a href="/" class="d-flex align-items-center">
        <img src="/assets/images/logo.svg" alt="CancerCare AI" height="38">
      </a>
      <a href="/" class="btn btn-cc-outline btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Home</a>
    </div>
  </nav>

  <main class="flex-grow-1 d-flex align-items-center py-5">
    <div class="container">
      <?= $content ?>
    </div>
  </main>

  <footer class="bg-white border-top py-3 text-center text-muted small">
    CancerCare AI — Academic Research Demonstration. Not a clinical diagnostic device.
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/assets/js/auth.js"></script>
</body>
</html>


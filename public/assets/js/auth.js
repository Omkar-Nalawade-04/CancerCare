// CancerCare AI — Auth UX (Role Tabs, Password Toggle, Strength Meter)
document.addEventListener('DOMContentLoaded', () => {
  // Role switcher tabs
  const roleTabs = document.querySelectorAll('#roleTabs .nav-link');
  const roleInput = document.getElementById('loginRoleInput');
  const roleLabel = document.getElementById('roleBtnLabel');
  if (roleTabs.length && roleInput) {
    roleTabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        roleTabs.forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        const r = btn.dataset.role;
        roleInput.value = r;
        if (roleLabel) {
          roleLabel.textContent = r.charAt(0).toUpperCase() + r.slice(1);
        }
      });
    });
  }

  // Show/hide password toggle
  document.querySelectorAll('.toggle-password').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.target);
      if (!target) return;
      const isPwd = target.type === 'password';
      target.type = isPwd ? 'text' : 'password';
      btn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  });

  // Password strength indicator
  const pwdInput = document.getElementById('regPassword');
  const bar = document.getElementById('passwordStrengthBar');
  const txt = document.getElementById('passwordStrengthText');
  if (pwdInput && bar && txt) {
    pwdInput.addEventListener('input', () => {
      const val = pwdInput.value;
      let score = 0;
      if (val.length >= 8) score += 25;
      if (/[A-Z]/.test(val)) score += 25;
      if (/[0-9]/.test(val)) score += 25;
      if (/[^A-Za-z0-9]/.test(val)) score += 25;
      bar.style.width = score + '%';
      bar.className = 'progress-bar ' + (score < 50 ? 'bg-danger' : score < 75 ? 'bg-warning' : 'bg-success');
      txt.textContent = score === 0 ? '' : score < 50 ? 'Weak password' : score < 75 ? 'Moderate password' : 'Strong password';
    });
  }
});


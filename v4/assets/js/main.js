// Accessible mobile navigation; links remain usable without animation.
(function () {
  var burger = document.getElementById('menu-toggle');
  var mobile = document.getElementById('mobile-menu');
  function closeMenu() {
    if (!mobile || !burger) return;
    mobile.hidden = true;
    burger.setAttribute('aria-expanded', 'false');
    burger.setAttribute('aria-label', 'Open menu');
  }
  if (burger && mobile) {
    burger.addEventListener('click', function () {
      mobile.hidden = !mobile.hidden;
      burger.setAttribute('aria-expanded', String(!mobile.hidden));
      burger.setAttribute('aria-label', mobile.hidden ? 'Open menu' : 'Close menu');
    });
    mobile.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeMenu); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mobile.hidden) { closeMenu(); burger.focus(); } });
    window.matchMedia('(min-width: 1024px)').addEventListener('change', closeMenu);
  }
  var toggle = document.getElementById('toggle-password');
  var password = document.getElementById('password');
  if (toggle && password) toggle.addEventListener('click', function () {
    var show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Hide' : 'Show';
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
  document.querySelectorAll('img').forEach(function (img) {
    img.addEventListener('error', function () { img.style.visibility = 'hidden'; });
  });
})();

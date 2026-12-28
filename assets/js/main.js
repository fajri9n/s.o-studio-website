document.addEventListener('DOMContentLoaded', function () {
  // Navbar scroll shadow
  const navbar = document.querySelector('.ob-navbar');
  if (navbar) {
    window.addEventListener('scroll', function () {
      if (window.scrollY > 20) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    });
  }

  // Smooth reveal animation
  const revealEls = document.querySelectorAll('.reveal-up');
  if ('IntersectionObserver' in window && revealEls.length > 0) {
    const observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1 }
    );
    revealEls.forEach(function (el) {
      observer.observe(el);
    });
  } else {
    revealEls.forEach(function (el) {
      el.classList.add('visible');
    });
  }

  // Image upload preview
  document.querySelectorAll('[data-preview-target]').forEach(function (input) {
    input.addEventListener('change', function () {
      const targetId = input.getAttribute('data-preview-target');
      const previewEl = document.getElementById(targetId);
      if (!previewEl || !input.files || !input.files[0]) return;
      const reader = new FileReader();
      reader.onload = function (e) {
        previewEl.src = e.target.result;
        previewEl.classList.remove('d-none');
      };
      reader.readAsDataURL(input.files[0]);
    });
  });

  // Confirmation dialog on forms/buttons with data-confirm
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const msg = el.getAttribute('data-confirm') || 'Apakah Anda yakin?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
});

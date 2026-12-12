/* صفحهٔ ورود — تعامل‌های ظاهری، بدون وابستگی و بدون مرحلهٔ ساخت */
(function () {
  "use strict";

  var form = document.querySelector("[data-login-form]");
  if (form) {
    form.addEventListener("submit", function () {
      var submit = form.querySelector("[data-submit-button]");

      if (submit && !submit.disabled) {
        submit.disabled = true;
        submit.textContent = "در حال ورود…";
      }
    });
  }

  var toggle = document.querySelector("[data-toggle-password]");
  var password = document.getElementById("password");

  if (!toggle || !password) {
    return;
  }

  toggle.addEventListener("click", function () {
    var isHidden = password.getAttribute("type") === "password";

    password.setAttribute("type", isHidden ? "text" : "password");
    toggle.setAttribute("aria-pressed", isHidden ? "true" : "false");
    toggle.setAttribute("aria-label", isHidden ? "پنهان کردن رمز عبور" : "نمایش رمز عبور");
  });
})();

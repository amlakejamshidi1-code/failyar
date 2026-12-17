/* صفحه‌های بازیابی رمز — تعامل‌های ظاهری، بدون وابستگی و بدون مرحلهٔ ساخت */
(function () {
  "use strict";

  function disableOnSubmit(form, selector, text) {
    if (!form) {
      return;
    }

    form.addEventListener("submit", function () {
      var button = form.querySelector(selector);

      if (button && !button.disabled) {
        button.disabled = true;
        button.textContent = text;
      }
    });
  }

  disableOnSubmit(document.querySelector("[data-reset-send-form]"), "[data-reset-send-button]", "در حال ارسال…");
  disableOnSubmit(document.querySelector("[data-reset-verify-form]"), "[data-reset-verify-button]", "در حال بررسی…");
  disableOnSubmit(document.querySelector("[data-password-reset-form]"), "[data-password-reset-button]", "در حال ثبت…");

  // کد فقط رقم باشد؛ با چسباندن کدی که فاصله دارد، فاصله‌اش پاک می‌شود.
  var codeInput = document.getElementById("reset-code");

  if (codeInput) {
    codeInput.addEventListener("input", function () {
      var cleaned = codeInput.value
        .replace(/[۰-۹]/g, function (digit) {
          return "۰۱۲۳۴۵۶۷۸۹".indexOf(digit);
        })
        .replace(/\D/g, "")
        .slice(0, 6);

      if (codeInput.value !== cleaned) {
        codeInput.value = cleaned;
      }
    });
  }

  // شمارهٔ فیلد مخفی همیشه از فیلد شماره گرفته می‌شود تا اگر کاربر شماره را
  // بین دو مرحله عوض کرد، کد به شمارهٔ قدیمی سنجیده نشود.
  var verifyForm = document.querySelector("[data-reset-verify-form]");
  var mobile = document.getElementById("reset-mobile");

  if (verifyForm && mobile) {
    verifyForm.addEventListener("submit", function () {
      var hidden = verifyForm.querySelector('input[name="phone"]');

      if (hidden && mobile.value) {
        hidden.value = mobile.value.replace(/[۰-۹]/g, function (digit) {
          return "۰۱۲۳۴۵۶۷۸۹".indexOf(digit);
        });
      }
    });
  }

  var toggle = document.querySelector("[data-toggle-password]");
  var password = document.getElementById("new-password");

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

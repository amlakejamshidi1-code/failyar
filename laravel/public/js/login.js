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

  /* ---------- ورود با کد پیامکی ---------- */

  var otpPanel = document.querySelector("[data-otp-panel]");
  var otpOpen = document.querySelector("[data-otp-open]");
  var sendForm = document.querySelector("[data-otp-send-form]");
  var verifyForm = document.querySelector("[data-otp-verify-form]");
  var verifyPhone = document.querySelector("[data-otp-verify-phone]");
  var resend = document.querySelector("[data-otp-resend-button]");
  var codeInput = document.getElementById("otp-code");

  function openOtp() {
    if (!otpPanel) {
      return;
    }

    otpPanel.hidden = false;

    if (otpOpen) {
      otpOpen.setAttribute("aria-expanded", "true");
    }

    // اگر کد قبلاً فرستاده شده، فوکوس مستقیم روی فیلد کد؛ وگرنه روی شماره.
    var target = document.getElementById("otp-mobile");
    if (verifyPhone && verifyPhone.value && codeInput) {
      target = codeInput;
    }

    if (target) {
      target.focus();
      target.select && target.select();
    }
  }

  if (otpOpen) {
    otpOpen.addEventListener("click", openOtp);
  }

  // بعد از ارسال کد (ریدایرکت با پیام موفقیت) پنل باید باز باشد، وگرنه
  // کاربر کد پیامک‌شده را می‌بیند ولی جایی برای وارد کردنش پیدا نمی‌کند.
  if (otpPanel && verifyPhone && verifyPhone.value) {
    openOtp();
  }

  if (sendForm) {
    sendForm.addEventListener("submit", function () {
      var button = sendForm.querySelector("[data-otp-send-button]");

      if (button && !button.disabled) {
        button.disabled = true;
        button.textContent = "در حال ارسال…";
      }
    });
  }

  if (verifyForm) {
    verifyForm.addEventListener("submit", function () {
      // شمارهٔ فیلد مخفی همیشه از فیلد شماره گرفته می‌شود تا با ویرایش
      // شماره بین دو مرحله از هم جدا نشود.
      var mobile = document.getElementById("otp-mobile");

      if (verifyPhone && mobile && mobile.value) {
        verifyPhone.value = mobile.value.replace(/[۰-۹]/g, function (digit) {
          return "۰۱۲۳۴۵۶۷۸۹".indexOf(digit);
        });
      }

      var button = verifyForm.querySelector("[data-otp-verify-button]");

      if (button && !button.disabled) {
        button.disabled = true;
        button.textContent = "در حال بررسی…";
      }
    });
  }

  if (resend && sendForm) {
    resend.addEventListener("click", function () {
      var mobile = document.getElementById("otp-mobile");

      if (mobile && verifyPhone && verifyPhone.value && !mobile.value) {
        mobile.value = verifyPhone.value;
      }

      // همان فرم ارسال دوباره استفاده می‌شود تا منطق سقف و پیام یکسان
      // در سرور یکی بماند؛ فقط دکمهٔ اصلی فعال می‌شود.
      var button = sendForm.querySelector("[data-otp-send-button]");

      if (button) {
        button.disabled = false;
        button.textContent = "دریافت کد ورود";
      }

      if (typeof sendForm.requestSubmit === "function") {
        sendForm.requestSubmit();
      } else {
        sendForm.submit();
      }
    });
  }

  // کد فقط رقم، و با چسباندن «123 456» فاصله‌اش پاک می‌شود.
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

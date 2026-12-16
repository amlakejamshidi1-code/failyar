(function () {
  "use strict";

  /*
   * دیالوگ تأیید مشترک برای فرم‌های [data-confirm].
   * همان الگوی follow-ups.js و properties.js است، ولی مستقل تا صفحهٔ حساب
   * به اسکریپت ماژول دیگری وابسته نشود.
   */
  var dialog = document.querySelector("[data-confirm-dialog]");
  var pendingForm = null;

  if (!dialog) {
    return;
  }

  var text = dialog.querySelector("[data-confirm-text]");
  var cancel = dialog.querySelector("[data-confirm-cancel]");
  var accept = dialog.querySelector("[data-confirm-accept]");

  var close = function () {
    pendingForm = null;
    if (dialog.open) {
      dialog.close();
    }
  };

  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (form.dataset.confirmed === "1") {
        return;
      }

      event.preventDefault();
      pendingForm = form;

      if (text) {
        text.textContent = form.getAttribute("data-confirm") || "";
      }

      if (typeof dialog.showModal === "function") {
        dialog.showModal();
      } else if (window.confirm(form.getAttribute("data-confirm") || "این عملیات انجام شود؟")) {
        form.dataset.confirmed = "1";
        form.submit();
      }
    });
  });

  if (cancel) {
    cancel.addEventListener("click", close);
  }

  if (accept) {
    accept.addEventListener("click", function () {
      if (!pendingForm) {
        return;
      }

      var form = pendingForm;
      form.dataset.confirmed = "1";
      dialog.close();
      form.submit();
    });
  }

  dialog.addEventListener("click", function (event) {
    if (event.target === dialog) {
      close();
    }
  });
})();

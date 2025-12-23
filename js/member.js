function openModal() {
  document.getElementById("editModal").style.display = "flex";
}

function closeModal() {
  document.getElementById("editModal").style.display = "none";
}

window.onclick = function (event) {
  var modal = document.getElementById("editModal");
  if (event.target == modal) {
    modal.style.display = "none";
  }
};

/* =========================
   FORMAT & VALIDATION
   ========================= */

function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidMYPhone(phone) {
  return /^01\d-?\d{7,8}$/.test(phone);
}

function toggleEdit(enable) {
  const form = document.getElementById("profileForm");
  const editBtn = document.getElementById("editBtn");
  const editActions = document.getElementById("editActions");

  const emailView = document.getElementById("emailViewMode");
  const emailEdit = document.getElementById("emailEditMode");
  const otpContainer = document.getElementById("otpContainer");
  const emailInput = document.getElementById("emailInput");

  const phoneView = document.getElementById("phoneViewMode");
  const phoneEdit = document.getElementById("phoneEditMode");
  const phoneInput = document.getElementById("phoneInput");

  if (enable) {
    form?.classList.add("is-editing");
    editBtn.style.display = "none";
    editActions.style.display = "flex";

    // Email
    emailView.style.display = "none";
    emailEdit.style.display = "flex";

    // Phone
    phoneView.style.display = "none";
    phoneEdit.style.display = "flex";
  } else {
    form?.classList.remove("is-editing");
    editBtn.style.display = "inline-flex";
    editActions.style.display = "none";

    // Email
    emailView.style.display = "block";
    emailEdit.style.display = "none";
    otpContainer.style.display = "none";

    if (emailInput) {
      emailInput.value = emailInput.dataset.original;
      emailView.querySelector(".view-text").innerText =
        emailInput.dataset.original;
      emailInput.readOnly = false;
    }

    // Phone ✅ FIXED
    phoneView.style.display = "block";
    phoneEdit.style.display = "none";

    if (phoneInput) {
      phoneInput.value = phoneInput.dataset.original;
      phoneView.querySelector(".view-text").innerText =
        phoneInput.dataset.original;
      phoneInput.readOnly = false;
    }
  }
}

function cancelEdit() {
  document.getElementById("otpContainer").style.display = "none";
  document.getElementById("sendOtpBtn").style.display = "none";
  document.getElementById("otpInput").value = "";

  document.getElementById("phoneOtpContainer").style.display = "none";
  document.getElementById("sendPhoneOtpBtn").style.display = "none";
  document.getElementById("phoneOtpInput").value = "";
  document.getElementById("phoneOtpMessage").innerText = "";
}

document.addEventListener("DOMContentLoaded", function () {
  const sendOtpBtn = document.getElementById("sendOtpBtn");
  const verifyOtpBtn = document.getElementById("verifyOtpBtn");
  const emailInput = document.getElementById("emailInput");
  const otpContainer = document.getElementById("otpContainer");
  const otpInput = document.getElementById("otpInput");
  const otpMessage = document.getElementById("otpMessage");
  const isVerifiedField = document.getElementById("isEmailVerified");

  const phoneInput = document.getElementById("phoneInput");
  const verifyPhoneOtpBtn = document.getElementById("verifyPhoneOtpBtn");
  const phoneOtpInput = document.getElementById("phoneOtpInput");
  const phoneOtpContainer = document.getElementById("phoneOtpContainer");
  const phoneMessage = document.getElementById("phoneOtpMessage");
  const isPhoneVerifiedField = document.getElementById("isPhoneVerified");

  /* ---------- Email ---------- */

  if (emailInput) {
    const emailError = document.createElement("small");
    emailError.style.color = "red";
    emailInput.after(emailError);

    emailInput.addEventListener("input", function () {
      const originalEmail = this.getAttribute("data-original");
      const currentEmail = this.value.trim();

      if (!isValidEmail(currentEmail)) {
        emailError.innerText = "Invalid email format";
        sendOtpBtn.style.display = "none";
        return;
      }

      emailError.innerText = "";

      if (currentEmail !== originalEmail && currentEmail !== "") {
        sendOtpBtn.style.display = "inline-block";
        isVerifiedField.value = "false";
      } else {
        sendOtpBtn.style.display = "none";
        otpContainer.style.display = "none";
      }
    });
  }

  if (sendOtpBtn) {
    sendOtpBtn.addEventListener("click", function () {
      if (!isValidEmail(emailInput.value)) {
        alert("Invalid email format");
        return;
      }

      sendOtpBtn.disabled = true;
      sendOtpBtn.innerText = "Sending...";

      fetch("send_otp_code.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "type=email&target=" + encodeURIComponent(emailInput.value),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.status === "success") {
            otpContainer.style.display = "block";
            alert("Code sent!");
          } else alert(data.message);

          sendOtpBtn.disabled = false;
          sendOtpBtn.innerText = "Verify";
        });
    });
  }

  if (verifyOtpBtn) {
    verifyOtpBtn.addEventListener("click", function () {
      fetch("verify_otp_code.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "type=email&otp=" + encodeURIComponent(otpInput.value),
      })
        .then((res) => res.json())
        .then((data) => {
          if (data.status === "success") {
            otpMessage.style.color = "green";
            otpMessage.innerText = "Verified!";
            isVerifiedField.value = "true";
            emailInput.readOnly = true;
            sendOtpBtn.style.display = "none";
            otpContainer.style.display = "none";
          } else {
            otpMessage.style.color = "red";
            otpMessage.innerText = "Invalid Code";
          }
        });
    });
  }

  /* ---------- Phone ---------- */

  if (phoneInput) {
    const phoneError = document.createElement("small");
    phoneError.style.color = "red";
    phoneInput.after(phoneError);

    phoneInput.addEventListener("input", function () {
      this.value = formatMYPhone(this.value);

      const originalPhone = this.getAttribute("data-original");
      const currentPhone = this.value.trim();

      if (!isValidMYPhone(currentPhone)) {
        phoneError.innerText = "Invalid Malaysia phone number";
        sendPhoneOtpBtn.style.display = "none";
        return;
      }

      phoneError.innerText = "";

      if (currentPhone !== originalPhone && currentPhone !== "") {
        sendPhoneOtpBtn.style.display = "inline-block";
        if (isPhoneVerifiedField) isPhoneVerifiedField.value = "false";
      } else {
        sendPhoneOtpBtn.style.display = "none";
        if (phoneOtpContainer) phoneOtpContainer.style.display = "none";
      }
    });
  }
  document
    .getElementById("profileForm")
    .addEventListener("submit", function (e) {
      const emailInput = document.getElementById("emailInput");
      const phoneInput = document.getElementById("phoneInput");
      const isEmailVerified = document.getElementById("isEmailVerified");
      const isPhoneVerified = document.getElementById("isPhoneVerified");

      /* ===== Email Validation ===== */
      if (emailInput) {
        const email = emailInput.value.trim();
        const originalEmail = emailInput.getAttribute("data-original");

        if (!isValidEmail(email)) {
          alert("Please enter a valid email address.");
          e.preventDefault();
          return;
        }

        if (email !== originalEmail && isEmailVerified.value !== "true") {
          alert("Please verify your email before saving.");
          e.preventDefault();
          return;
        }
      }

      /* ===== Phone Validation ===== */
      if (phoneInput) {
        const phone = phoneInput.value.trim();
        const originalPhone = phoneInput.getAttribute("data-original");

        if (!isValidMYPhone(phone)) {
          alert("Please enter a valid Malaysia phone number.");
          e.preventDefault();
          return;
        }

        if (phone !== originalPhone && isPhoneVerified.value !== "true") {
          alert("Please verify your phone number before saving.");
          e.preventDefault();
          return;
        }
      }
    });
});

function openAddressModal(data = null) {
  const modal = document.getElementById("addressModal");
  const modalTitle = document.getElementById("modalTitle");
  const addressForm = document.getElementById("addressForm");

  const addr_id = document.getElementById("addr_id");
  const addr_type = document.getElementById("addr_type");
  const addr_house = document.getElementById("addr_house");
  const addr_street = document.getElementById("addr_street");
  const addr_city = document.getElementById("addr_city");
  const addr_state = document.getElementById("addr_state");
  const addr_zip = document.getElementById("addr_zip");

  modal.style.display = "flex";

  if (data) {
    modalTitle.innerText = "Edit Address";
    addr_id.value = data.id;
    addr_type.value = data.type;
    addr_house.value = data.house;
    addr_street.value = data.street;
    addr_city.value = data.city;
    addr_state.value = data.state;
    addr_zip.value = data.zip;
  } else {
    modalTitle.innerText = "Add New Address";
    addressForm.reset();
    addr_id.value = "";
  }
}

function closeAddressModal() {
  document.getElementById("addressModal").style.display = "none";
}

function handleAddressSubmit(e) {
  e.preventDefault();

  const addressForm = document.getElementById("addressForm");
  const data = new FormData(addressForm);
  data.append("action", "save");

  fetch("address_ajax.php", {
    method: "POST",
    body: data,
  })
    .then((res) => res.json())
    .then((d) => {
      if (d.success) {
        closeAddressModal();
        location.reload();
      } else {
        alert(d.message || "Failed to save address");
      }
    })
    .catch((err) => {
      console.error(err);
      alert("Server error while saving address");
    });
}

function togglePasswordEdit(enable) {
  const form = document.getElementById("passwordForm");
  const pwInputs = form.querySelectorAll(".pw-input");

  const editBtn = document.getElementById("pwEditBtn");
  const editActions = document.getElementById("pwEditActions");

  if (enable) {
    form.classList.add("is-editing");

    pwInputs.forEach(input => {
      input.disabled = false;
    });

    editBtn.style.display = "none";
    editActions.style.display = "flex";
  } else {
    form.classList.remove("is-editing");

    pwInputs.forEach(input => {
      input.disabled = true;
      input.value = "";
    });

    editBtn.style.display = "inline-flex";
    editActions.style.display = "none";
  }
}

document.addEventListener("DOMContentLoaded", () => {
  const hasError = document.getElementById("pwHasError");

  if (hasError && hasError.value === "1") {
    togglePasswordEdit(true);
  }
});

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

/* =========================
   PROFILE EDIT TOGGLE
   ========================= */

function toggleEdit(enable) {
  const form = document.getElementById("profileForm");
  const editBtn = document.getElementById("editBtn");
  const editActions = document.getElementById("editActions");

  const emailView = document.getElementById("emailViewMode");
  const emailEdit = document.getElementById("emailEditMode");
  const emailInput = document.getElementById("emailInput");

  const phoneView = document.getElementById("phoneViewMode");
  const phoneEdit = document.getElementById("phoneEditMode");
  const phoneInput = document.getElementById("phoneInput");

  if (enable) {
    form?.classList.add("is-editing");
    editBtn.style.display = "none";
    editActions.style.display = "flex";

    emailView.style.display = "none";
    emailEdit.style.display = "flex";

    phoneView.style.display = "none";
    phoneEdit.style.display = "flex";
  } else {
    form?.classList.remove("is-editing");
    editBtn.style.display = "inline-flex";
    editActions.style.display = "none";

    emailView.style.display = "block";
    emailEdit.style.display = "none";

    phoneView.style.display = "block";
    phoneEdit.style.display = "none";

    if (emailInput) {
      emailInput.value = emailInput.dataset.original;
      emailView.querySelector(".view-text").innerText =
        emailInput.dataset.original;
    }

    if (phoneInput) {
      phoneInput.value = phoneInput.dataset.original;
      phoneView.querySelector(".view-text").innerText =
        phoneInput.dataset.original;
    }
  }
}

/* =========================
   INPUT VALIDATION
   ========================= */

document.addEventListener("DOMContentLoaded", function () {
  const emailInput = document.getElementById("emailInput");
  const phoneInput = document.getElementById("phoneInput");

  /* ---------- Email ---------- */
  if (emailInput) {
    const emailError = document.createElement("small");
    emailError.style.color = "red";
    emailInput.after(emailError);

    emailInput.addEventListener("input", function () {
      const email = this.value.trim();

      if (!isValidEmail(email)) {
        emailError.innerText = "Invalid email format";
      } else {
        emailError.innerText = "";
      }
    });
  }

  /* ---------- Phone ---------- */
  if (phoneInput) {
    const phoneError = document.createElement("small");
    phoneError.style.color = "red";
    phoneInput.after(phoneError);

    phoneInput.addEventListener("input", function () {
      const phone = this.value.trim();

      if (!isValidMYPhone(phone)) {
        phoneError.innerText = "Invalid Malaysia phone number";
      } else {
        phoneError.innerText = "";
      }
    });
  }

  /* ---------- Form Submit ---------- */
  document
    .getElementById("profileForm")
    ?.addEventListener("submit", function (e) {
      if (emailInput && !isValidEmail(emailInput.value.trim())) {
        alert("Please enter a valid email address.");
        e.preventDefault();
        return;
      }

      if (phoneInput && !isValidMYPhone(phoneInput.value.trim())) {
        alert("Please enter a valid Malaysia phone number.");
        e.preventDefault();
        return;
      }
    });
});

/* =========================
   ADDRESS MODAL
   ========================= */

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
    .catch(() => alert("Server error while saving address"));
}

/* =========================
   PASSWORD EDIT
   ========================= */

function togglePasswordEdit(enable) {
  const form = document.getElementById("passwordForm");
  const pwInputs = form.querySelectorAll(".pw-input");
  const toggleIcons = form.querySelectorAll(".toggle-password");
  const editBtn = document.getElementById("pwEditBtn");
  const editActions = document.getElementById("pwEditActions");

  if (enable) {
    // Enter edit mode
    form.classList.add("is-editing");

    pwInputs.forEach(input => {
      input.disabled = false;
    });

    toggleIcons.forEach(icon => {
      icon.classList.remove("disabled");
      icon.style.display = "inline"; // 👁 SHOW
    });

    editBtn.style.display = "none";
    editActions.style.display = "flex";
  } else {
    // Exit edit mode
    form.classList.remove("is-editing");

    pwInputs.forEach(input => {
      input.disabled = true;
      input.type = "password";
      input.value = "";
    });

    toggleIcons.forEach(icon => {
      icon.classList.add("disabled");
      icon.textContent = "👁";
      icon.style.display = "none"; // 👁 HIDE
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
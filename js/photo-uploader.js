document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".photo-uploader").forEach((box) => {
    const img = box.querySelector(".photo-preview");
    const input = box.querySelector(".photo-input");
    const btn = box.querySelector(".btn-change-photo");

    const uploadUrl = box.dataset.uploadUrl;
    const userId = box.dataset.id;

    btn.addEventListener("click", () => input.click());

    /* ===== Drag & Drop ===== */
    box.addEventListener("dragover", (e) => {
      e.preventDefault();
      box.classList.add("dragging");
    });

    box.addEventListener("dragleave", () => {
      box.classList.remove("dragging");
    });

    box.addEventListener("drop", (e) => {
      e.preventDefault();
      box.classList.remove("dragging");

      const file = e.dataTransfer.files[0];
      if (file) uploadFile(file);
    });

    /* ===== File Select ===== */
    input.addEventListener("change", () => {
      if (input.files.length) {
        uploadFile(input.files[0]);
      }
    });

    function uploadFile(file) {
      if (!file.type.startsWith("image/")) {
        alert("Please upload an image file");
        return;
      }

      // 🔹 Preview
      const reader = new FileReader();
      reader.onload = (e) => (img.src = e.target.result);
      reader.readAsDataURL(file);

      const fd = new FormData();
      fd.append("photo", file);
      fd.append("id", userId); // ✅ send ID

      fetch(uploadUrl, {
        method: "POST",
        body: fd,
      })
        .then((r) => r.json())
        .then((res) => {
          if (!res.success) {
            alert(res.message || "Upload failed");
            return;
          }

          img.src = res.url + "?t=" + Date.now();
        })
        .catch(() => alert("Upload error"));
    }
  });
});

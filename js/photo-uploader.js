document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".photo-uploader").forEach((box) => {
    const img = box.querySelector(".photo-preview");
    const input = box.querySelector(".photo-input");
    const btn = box.querySelector(".btn-change-photo");

    const uploadUrl = box.dataset.uploadUrl;
    const fieldName = box.dataset.field;

    btn.addEventListener("click", () => input.click());

    input.addEventListener("change", () => {
      if (!input.files.length) return;

      const file = input.files[0];

      // Basic validation
      if (!file.type.startsWith("image/")) {
        alert("Please select an image file");
        return;
      }

      // 🔹 Preview instantly
      const reader = new FileReader();
      reader.onload = (e) => (img.src = e.target.result);
      reader.readAsDataURL(file);

      // 🔹 Upload to server
      const fd = new FormData();
      fd.append("photo", file);
      fd.append("field", fieldName);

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

          // Update image with saved path
          img.src = res.url + "?t=" + Date.now();
        })
        .catch(() => alert("Upload error"));
    });
  });
});

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".photo-uploader").forEach((box) => {
    const img = box.querySelector("img");
    const uploadUrl = box.dataset.uploadUrl;
    const id = box.dataset.id;
    const table = box.dataset.table;
    const idColumn = box.dataset.idColumn;
    const photoColumn = box.dataset.column;
    const folder = box.dataset.folder;

    // Click avatar or camera button
    box.addEventListener("click", (e) => {
      // Prevent triggering twice if clicking camera button
      if (e.target.tagName.toLowerCase() === "button") return;

      const input = document.createElement("input");
      input.type = "file";
      input.accept = "image/jpeg,image/png,image/webp";
      input.click();

      input.addEventListener("change", () => {
        if (input.files.length) {
          uploadFile(input.files[0]);
        }
      });
    });

    // Drag & drop
    box.addEventListener("dragover", (e) => {
      e.preventDefault();
      box.classList.add("dragging");
    });
    box.addEventListener("dragleave", () => box.classList.remove("dragging"));
    box.addEventListener("drop", (e) => {
      e.preventDefault();
      box.classList.remove("dragging");
      if (e.dataTransfer.files.length) uploadFile(e.dataTransfer.files[0]);
    });

    function uploadFile(file) {
      const allowedTypes = ["image/jpeg", "image/png", "image/webp"];
      if (!allowedTypes.includes(file.type)) {
        alert("Please upload a JPEG, PNG, or WebP image");
        return;
      }

      // Preview immediately
      const reader = new FileReader();
      reader.onload = (e) => (img.src = e.target.result);
      reader.readAsDataURL(file);

      const formData = new FormData();
      formData.append("photo", file);
      formData.append("id", id);
      formData.append("table", table);
      formData.append("idColumn", idColumn);
      formData.append("photoColumn", photoColumn);
      formData.append("folder", folder);

      fetch(uploadUrl, {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          if (!data.success) {
            alert(data.message || "Upload failed");
            return;
          }
          // Append timestamp to prevent cache
          img.src = data.url + "?t=" + Date.now();
        })
        .catch((err) => {
          console.error(err);
          alert("Upload error. Please try again.");
        });
    }
  });
});

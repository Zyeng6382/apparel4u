$(document).ready(function () {
  // 1. DATA INITIALIZATION
  let products = window.dbProducts || [];
  let availableColors = window.dbColors || [];

  // Helper functions
  function getStockStatus(qty) {
    qty = parseInt(qty);
    if (qty <= 25) return { text: "Alert", class: "status-alert" };
    if (qty <= 50) return { text: "Attention", class: "status-attention" };
    return { text: "Stocked", class: "status-stocked" };
  }

  // 2. PAGE SPECIFIC: PRODUCT LIST (products.php)
  if ($("#productTableBody").length) {
    // --- A. Populate Filter Dropdowns ---
    const filterSelect = $("#filterColor");
    filterSelect.html('<option value="">All</option>');
    availableColors.sort((a, b) => a.color_name.localeCompare(b.color_name));
    availableColors.forEach((c) => {
      filterSelect.append(
        `<option value="${c.color_name}">${c.color_name}</option>`
      );
    });

    // --- B. Render Table Function ---
    function renderTable() {
      const tbody = $("#productTableBody");
      tbody.empty();

      // Get Filter Values
      const filterAudience = $("#filterAudience").val();
      const filterCategory = $("#filterCategory").val();
      const filterSize = $("#filterSize").val();
      const filterColor = $("#filterColor").val();

      // Filter Data
      const filteredProducts = products.filter((p) => {
        const matchAudience =
          filterAudience === "" || p.audience === filterAudience;
        const matchCategory =
          filterCategory === "" || p.category === filterCategory;
        const matchColor = filterColor === "" || p.color === filterColor;
        const matchSize = filterSize === "" || p.size === filterSize;
        return matchAudience && matchCategory && matchColor && matchSize;
      });

      // Generate Rows
      filteredProducts.forEach((p) => {
        const stockStatus = getStockStatus(p.quantity);

        const isActive = (p.status || "Active") === "Active";
        const statusBadge = isActive
          ? `<span class="status-tag status-stocked">Active</span>`
          : `<span class="status-tag status-alert">Inactive</span>`;

        const imgHtml = p.image
          ? `<img src="${p.image}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">`
          : `<div style="width:40px; height:40px; background:#eee; border-radius:4px;"></div>`;

        // Render Row
        const row = `
          <tr>
            <td>${imgHtml}</td>
            <td>${p.sku}</td>
            <td>${p.name}</td>
            <td>${p.category}</td>
            <td>${p.color}</td>
            <td>${p.audience}</td>
            <td>RM ${p.price}</td>
            <td>${p.quantity}</td>
            <td><span class="status-tag ${stockStatus.class}">${stockStatus.text}</span></td>
            <td>${statusBadge}</td>
            <td class="action-cell">
               <button type="button" class="more-btn">⋮</button>
               <div class="action-menu">
                 <button type="button" class="edit-btn" data-sku="${p.sku}">Edit</button>
                 <button type="button" class="delete-btn" data-sku="${p.sku}">Delete</button>
               </div>
            </td>
          </tr>
        `;
        tbody.append(row);
      });

      $("#totalItems").text(filteredProducts.length);
    }

    // --- C. Render Stock Alerts ---
    function renderStockAlerts() {
      const alertContent = $(".collapsible-container .content");
      const alertButton = $(".collapsible");

      // Filter items with Low Stock (<= 10)
      const lowStockItems = products.filter((p) => parseInt(p.quantity) <= 10);

      alertContent.empty();

      if (lowStockItems.length > 0) {
        alertButton.html(`⚠️ Stock Alerts <b>(${lowStockItems.length})</b>`);
        alertButton.removeClass("safe-state").addClass("alert-state");

        let html = '<div class="alert-list">';
        lowStockItems.forEach((p) => {
          html += `
            <div class="alert-item">
                <div class="alert-info">
                    <div class="alert-info-title">
                        ${p.name} <span class="alert-sku">(${p.sku})</span>
                    </div>
                    <div class="alert-sub-text">
                        ${p.category} • ${p.size} • ${p.color}
                    </div>
                </div>
                <div class="alert-actions">
                    <span class="restock-status">Only ${p.quantity} Left</span>
                    <button class="btn-small edit-btn" data-sku="${p.sku}">Restock</button>
                </div>
            </div>`;
        });
        html += "</div>";
        alertContent.html(html);
      } else {
        alertButton.html(`Stock Alerts (0)`);
        alertButton.removeClass("alert-state").addClass("safe-state");
        alertContent.html(
          '<div class="empty-alert-msg">All items are stocked.</div>'
        );
      }
    }

    // --- D. Initial Load Calls ---
    renderTable();
    renderStockAlerts();

    // --- E. Event Listeners ---
    $("#filterAudience, #filterCategory, #filterSize, #filterColor").on(
      "change",
      renderTable
    );

    // Edit Button Click
    $(document).on("click", ".edit-btn", function (e) {
      e.preventDefault();
      const skuToEdit = $(this).data("sku");
      window.location.href = `add-product.php?sku=${skuToEdit}`;
    });

    // Delete Button Click
    $(document).on("click", ".delete-btn", function (e) {
      e.preventDefault();
      const skuToDelete = $(this).data("sku");
      if (confirm("Are you sure you want to delete this product?")) {
        window.location.href = `delete-product.php?sku=${skuToDelete}`;
      }
    });

    // Action Menu Toggle
    $(document).on("click", ".more-btn", function (e) {
      e.stopPropagation();
      $(".action-menu").not($(this).next()).hide();
      $(this).next(".action-menu").toggle();
    });
    $(document).click(() => $(".action-menu").hide());

    // Collapsible Toggle
    $(".collapsible")
      .off("click")
      .on("click", function () {
        $(this).toggleClass("active");
        var content = $(this).next();
        if (content.is(":visible")) {
          content.slideUp(300);
        } else {
          content.slideDown(300);
        }
      });
  }

  // 3. PAGE SPECIFIC: ADD/EDIT PRODUCT
  if ($("#newColor").length) {
    // A. Populate Color Dropdown
    function populateColorDropdown() {
      const select = $("#newColor");
      const currentVal = select.val();
      select.empty();

      availableColors.sort((a, b) => a.color_name.localeCompare(b.color_name));

      availableColors.forEach((c) => {
        select.append(
          `<option value="${c.color_name}" data-code="${c.color_code}">
             ${c.color_name} - ${c.color_code}
           </option>`
        );
      });

      if (currentVal) select.val(currentVal);
    }
    populateColorDropdown();

    // B. Handle "Add New Color" Button (AJAX)
    $("#addColorBtn").click(function (e) {
      e.preventDefault();

      const name = $("#customColorName").val().trim();
      const code = $("#customColorCode").val().trim().toUpperCase();
      const msg = $("#colorMsg");

      // 1. Client-Side Validation (Regex: Only Letters)
      const letterOnlyRegex = /^[A-Za-z]+$/;

      if (!name || !code) {
        msg.text("Both fields are required.").show();
        return;
      }

      if (!letterOnlyRegex.test(name) || !letterOnlyRegex.test(code)) {
        msg.text("No numbers or symbols allowed!").show();
        return;
      }

      // 2. Send to PHP
      fetch("../../assets/php/ajax_add_color.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name: name, code: code }),
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            availableColors.push({ color_name: name, color_code: code });
            populateColorDropdown();
            $("#newColor").val(name);

            // Clear inputs
            $("#customColorName").val("");
            $("#customColorCode").val("");
            msg.hide();
            alert("Color Added Successfully!");

            generateSKU();
          } else {
            msg.text(data.message).show();
          }
        })
        .catch((err) => {
          msg.text("System Error. Check console.").show();
          console.error(err);
        });
    });

    // C. Image Preview for Multiple Uploads
    $("#productImageInput").change(function () {
      const files = this.files;
      const box = $(".image-upload-box");
      const placeholder = $("#uploadPlaceholder");

      // 1. Check Limit
      if (files.length > 4) {
        alert("Maximum 4 images allowed.");
        this.value = "";
        return;
      }

      // 2. Reset Box: Remove old images AND old layout classes
      box.find(".preview-slice").remove();
      box.removeClass("has-images layout-1 layout-2 layout-3 layout-4");

      if (files.length > 0) {
        placeholder.hide();
        box.addClass("has-images");
        box.addClass(`layout-${files.length}`);

        Array.from(files).forEach((file) => {
          const reader = new FileReader();
          reader.onload = function (e) {
            const img = `
                    <div class="preview-slice">
                        <img src="${e.target.result}">
                    </div>`;
            box.append(img);
          };
          reader.readAsDataURL(file);
        });
      } else {
        placeholder.show();
      }
    });

    // D. Automatic SKU Generator
    function generateSKU() {
      var baseCode = $("#productCode").val().toUpperCase().trim();
      var size = $("#newSize").val();
      var selectedOption = $("#newColor").find(":selected");
      var colorCode = selectedOption.data("code") || "XXX";

      if (baseCode && size) {
        var finalString = `${baseCode}-${colorCode}-${size}`;
        $("#finalSku").val(finalString);
      } else {
        $("#finalSku").val("");
      }
    }
    $("#productCode, #newColor, #newSize").on("input change", generateSKU);
    setTimeout(generateSKU, 500);

    // E. Check for Edit Mode (Pre-fill Form)
    const urlParams = new URLSearchParams(window.location.search);
    const editSku = urlParams.get("sku");

    if (editSku) {
      const p = products.find((prod) => prod.sku === editSku);
      if (p) {
        $("h2").text("Edit Product: " + p.name);
        $(".btn-save").text("Update Product");

        let parts = p.sku.split("-");
        if (parts.length >= 3) {
          $("#productCode").val(parts[0]);
        }

        $("#newName").val(p.name);
        $("#newCategory").val(p.category);
        $("#newColor").val(p.color);
        $("#newSize").val(p.size);
        $("#newAudience").val(p.audience);
        $("#newPrice").val(p.price);
        $("#newQty").val(p.quantity); // Using DB column name
        $("#newStatus").val(p.status || "Active");

        if (p.image) {
          $("#imagePreview").attr("src", p.image).show();
          $("#uploadPlaceholder").hide();
        }
      }
    }
  }

  // 4. GLOBAL HEADER LOGIC
  $("#tableSearch").on("keyup search input", function () {
    var value = $(this).val().toLowerCase();
    $("#productTableBody tr").filter(function () {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
    });
  });

  $("#profileTrigger").click(function (e) {
    e.stopPropagation();
    $("#profileDropdown").toggle();
  });
});

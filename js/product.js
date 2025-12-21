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

  function getProductStatus(status) {
    const safeStatus = status || "Active";
    if (safeStatus === "Active") {
      return { text: "Active", class: "status-stocked" };
    } else {
      return { text: "Inactive", class: "status-alert" };
    }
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
      const filterStock = $("#filterStock").val();
      const filterStatus = $("#filterStatus").val();

      // Filter Data
      const filteredProducts = products.filter((p) => {
        const matchAudience =
          filterAudience === "" || p.audience === filterAudience;
        const matchCategory =
          filterCategory === "" || p.category === filterCategory;
        const matchColor = filterColor === "" || p.color === filterColor;
        const matchSize = filterSize === "" || p.size === filterSize;
        const matchStock =
          filterStock === "" || getStockStatus(p.quantity).text === filterStock;
        const matchStatus = filterStatus === "" || p.status === filterStatus;
        return (
          matchAudience &&
          matchCategory &&
          matchColor &&
          matchSize &&
          matchStock &&
          matchStatus
        );
      });

      // Generate Rows
      filteredProducts.forEach((p) => {
        const stockInfo = getStockStatus(p.quantity);
        const statusInfo = getProductStatus(p.status);

        const imgHtml = p.image
          ? `<img src="${p.image}" class="product-thumbnail">`
          : `<div class="thumbnail-placeholder"></div>`;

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
            <td><span class="status-tag ${stockInfo.class}">${stockInfo.text}</span></td>
            <td><span class="status-tag ${statusInfo.class}">${statusInfo.text}</span></td>
            <td class="action-cell">
               <button type="button" class="more-btn">⋮</button>
               <div class="action-menu">
                <button type="button" class="edit-btn" data-id="${p.product_id}">Edit</button>
                <button type="button" class="delete-btn" data-sku="${p.product_id}">Delete</button>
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

      const lowStockItems = products.filter((p) => {
        const status = getStockStatus(p.quantity);
        return status.text === "Alert";
      });
      alertContent.empty();

      if (lowStockItems.length > 0) {
        alertButton.html(`⚠️ Stock Alerts <b>(${lowStockItems.length})</b>`);
        alertButton.removeClass("safe-state").addClass("alert-state");

        let html = '<div class="alert-list">';

        lowStockItems.forEach((p) => {
          const status = getStockStatus(p.quantity);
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
                    Stock left: ${p.quantity}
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
    $(
      "#filterAudience, #filterCategory, #filterSize, #filterColor, #filterStock, #filterStatus"
    ).on("change", renderTable);

    // Edit Button Click
    $(document).on("click", ".edit-btn", function (e) {
      e.preventDefault();
      const idToEdit = $(this).data("id");
      window.location.href = `add-product.php?id=${idToEdit}`;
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

      // Default Option
      select.append('<option value="">-- Select Color --</option>');

      // Add Existing Colors
      availableColors.sort((a, b) => a.color_name.localeCompare(b.color_name));
      availableColors.forEach((c) => {
        select.append(
          `<option value="${c.color_name}" data-code="${c.color_code}">
             ${c.color_name} - ${c.color_code}
           </option>`
        );
      });
      select.append(
        '<option value="other" style=" color: blue;">+ Add New Color...</option>'
      );
      if (currentVal) select.val(currentVal);
    }
    populateColorDropdown();

    $("#newColor").change(function () {
      const value = $(this).val();
      const customBox = $("#customColorContainer");
      const customInput = $("#customColorName");

      if (value === "other") {
        customBox.slideDown();
        customInput.prop("required", true);
      } else {
        customBox.slideUp();
        customInput.prop("required", false);
        $("#customColorName").val("");
        $("#customColorCode").val("");
      }
      $("#newCode").trigger("input");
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
      var baseCode = $("#newCode").val();
      baseCode = baseCode ? baseCode.toUpperCase().trim() : "";
      var size = $("#newSize").val();
      var colorCode = "XXX";
      var selectedVal = $("#newColor").val();

      if (selectedVal === "other") {
        var customCode = $("#customColorCode").val();
        if (customCode) {
          colorCode = customCode.toUpperCase().trim();
        }
      } else {
        var selectedOption = $("#newColor").find(":selected");
        colorCode = selectedOption.data("code") || "XXX";
      }

      if (baseCode && size) {
        var finalString = `${baseCode}-${colorCode}-${size}`;
        $("#finalSku").val(finalString);
      } else {
        $("#finalSku").val("");
      }
    }
    $("#newCode, #newColor, #newSize, #customColorCode").on(
      "input change",
      generateSKU
    );
    setTimeout(generateSKU, 500);

    // E. Check for Edit Mode (Pre-fill Form)
    if (window.currentProduct) {
      const p = window.currentProduct;

      // 1. Update Page Title & Button
      $("h2").text("Edit Product: " + p.name);
      $(".btn-save").text("Update Product");

      if ($("#editProductId").length === 0) {
        $("form").append(
          `<input type="hidden" id="editProductId" name="product_id" value="${p.product_id}">`
        );
      }
      $("#newName").val(p.name);
      $("#newCategory").val(p.category);
      $("#newPrice").val(p.price);
      $("#newDesc").val(p.description);
      $("#newAudience").val(p.audience_type);
      $("#newStatus").val(p.product_status);
      $("#newColor").val(p.color_name);
      $("#newSize").val(p.size);
      $("#newQty").val(p.quantity);
      if (p.product_code) {
        $("#newCode").val(p.product_code);
      } else if (p.sku) {
        let parts = p.sku.split("-");
        if (parts.length >= 1) $("#newCode").val(parts[0]);
      }

      setTimeout(function () {
        $("#newCode").trigger("input");
      }, 100);

      if (p.all_images) {
        const box = $(".image-upload-box");
        const placeholder = $("#uploadPlaceholder");
        const images = p.all_images.split(",");
        placeholder.hide();
        box.addClass("has-images");
        box.removeClass("layout-1 layout-2 layout-3 layout-4");
        box.addClass(`layout-${images.length}`);

        let imgsHTML = "";
        images.forEach((url) => {
          imgsHTML += `
                <div class="preview-slice">
                    <img src="${url}" style="width: 100%; height: 100%; object-fit: cover;">
                </div>`;
        });

        box.find(".preview-slice").remove();
        box.append(imgsHTML);
      }
    }
  }
});

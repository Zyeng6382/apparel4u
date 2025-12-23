// --- GLOBAL DATA ---
let products = window.dbProducts || [];
let availableColors = window.dbColors || [];

//  1. HELPER FUNCTIONS
function getStockStatus(qty) {
  qty = parseInt(qty);
  if (qty <= 25) return { text: "Alert", class: "status-alert" };
  if (qty <= 50) return { text: "Attention", class: "status-attention" };
  return { text: "Stocked", class: "status-stocked" };
}

function getProductStatus(status) {
  return status === "Active"
    ? { text: "Active", class: "status-stocked" }
    : { text: "Inactive", class: "status-alert" };
}

// Reusable Pagination Renderer
function renderPagination(currentPage, totalItems, limit) {
  const container = $("#paginationContainer");
  const totalPages = Math.ceil(totalItems / limit);

  // Update "1-10 of 50" text
  const start = totalItems > 0 ? (currentPage - 1) * limit + 1 : 0;
  const end = Math.min(currentPage * limit, totalItems);
  $("#totalItems").text(`${start}-${end} of ${totalItems}`);

  container.empty();
  if (totalPages <= 1) return;

  const makeBtn = (text, cls = "", disabled = "") =>
    `<button class="page-btn ${cls}" ${disabled} data-page="${text}">${text}</button>`;

  // Prev
  container.append(
    `<button class="page-btn prev-page" ${
      currentPage === 1 ? "disabled" : ""
    }>&lt;</button>`
  );

  const pagesToShow = [];
  if (totalPages <= 7) {
    for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
  } else {
    pagesToShow.push(1);
    if (currentPage > 4) pagesToShow.push("...");
    let s = Math.max(2, currentPage - 1),
      e = Math.min(totalPages - 1, currentPage + 1);
    if (currentPage < 4) {
      s = 2;
      e = 4;
    }
    if (currentPage > totalPages - 3) {
      s = totalPages - 3;
      e = totalPages - 1;
    }
    for (let i = s; i <= e; i++) pagesToShow.push(i);
    if (currentPage < totalPages - 3) pagesToShow.push("...");
    pagesToShow.push(totalPages);
  }

  pagesToShow.forEach((p) => {
    if (p === "...") container.append(`<span class="page-dots">•••</span>`);
    else
      container.append(
        makeBtn(p, "page-num " + (p === currentPage ? "active" : ""))
      );
  });

  // Next
  container.append(
    `<button class="page-btn next-page" ${
      currentPage === totalPages ? "disabled" : ""
    }>&gt;</button>`
  );
}

//  2. PAGE INITIALIZERS
/**
 * Logic for Page 1: Product List Table
 */
function initProductList() {
  let currentPage = 1;
  let rowsPerPage = 10;

  // Setup Color Dropdown
  const filterSelect = $("#filterColor");
  filterSelect.html('<option value="">All</option>');
  availableColors.sort((a, b) => a.color_name.localeCompare(b.color_name));
  availableColors.forEach((c) =>
    filterSelect.append(
      `<option value="${c.color_name}">${c.color_name}</option>`
    )
  );

  function renderTable() {
    const tbody = $("#productTableBody");
    tbody.empty();

    // 1. GET ALL FILTER VALUES
    const filters = {
      aud: $("#filterAudience").val(),
      cat: $("#filterCategory").val(),
      size: $("#filterSize").val(),
      col: $("#filterColor").val(),
      stock: $("#filterStock").val(),
      stat: $("#filterStatus").val(),
    };

    // 2. GET PRICE RANGE VALUES
    const minRaw = $("#filterPriceMin").val();
    const maxRaw = $("#filterPriceMax").val();
    const minPrice = minRaw ? parseFloat(minRaw) : 0;
    const maxPrice = maxRaw ? parseFloat(maxRaw) : Infinity;

    // 3. FILTER LOGIC
    const filtered = products.filter((p) => {
      const stockInfo = getStockStatus(p.quantity);
      const pPrice = parseFloat(p.price);

      return (
        (!filters.aud || p.audience === filters.aud) &&
        (!filters.cat || p.category === filters.cat) &&
        (!filters.col || p.color === filters.col) &&
        (!filters.size || p.size === filters.size) &&
        (!filters.stock || stockInfo.text === filters.stock) &&
        (!filters.stat || (p.status || "Active") === filters.stat) &&
        pPrice >= minPrice &&
        pPrice <= maxPrice
      );
    });

    const startIdx = (currentPage - 1) * rowsPerPage;
    const pageData = filtered.slice(startIdx, startIdx + rowsPerPage);

    if (pageData.length === 0) {
      tbody.html(
        '<tr><td colspan="12" style="text-align:center; padding:20px; color:#999;">No products found</td></tr>'
      );
    } else {
      pageData.forEach((p) => {
        const stock = getStockStatus(p.quantity);
        const stat = getProductStatus(p.status);
        const img = p.image
          ? `<img src="${p.image}" class="product-thumbnail">`
          : `<div class="thumbnail-placeholder"></div>`;

        tbody.append(`
          <tr>
            <td>${img}</td>
            <td>${p.sku}</td>
            <td>${p.name}</td>
            <td>${p.category}</td>
            <td>${p.color}</td>
            <td>${p.audience}</td>
            <td>RM ${p.price}</td>
            <td>${p.quantity}</td>
            <td><span class="status-tag ${stock.class}">${stock.text}</span></td>
            <td><span class="status-tag ${stat.class}">${stat.text}</span></td>
            <td class="action-cell">
               <button type="button" class="more-btn">⋮</button>
               <div class="action-menu">
                 <button type="button" class="edit-btn" data-id="${p.product_id}">Edit</button>
                 <button type="button" class="delete-btn" data-sku="${p.sku}">Delete Variant</button>
               </div>
            </td>
          </tr>
        `);
      });
    }
    renderPagination(currentPage, filtered.length, rowsPerPage);
    renderStockAlerts();
  }

  // 3. Setup Listeners
  $("#rowsPerPage").change(function () {
    rowsPerPage = parseInt($(this).val());
    currentPage = 1;
    renderTable();
  });

  $(document).on("click", ".page-num", function () {
    currentPage = parseInt($(this).data("page"));
    renderTable();
  });

  $(document).on("click", ".prev-page", function () {
    if (currentPage > 1) {
      currentPage--;
      renderTable();
    }
  });

  $(document).on("click", ".next-page", function () {
    currentPage++;
    renderTable();
  });

  $(
    "#filterAudience, #filterCategory, #filterSize, #filterColor, #filterStock, #filterStatus, #filterPriceMin, #filterPriceMax"
  ).on("change input", () => {
    currentPage = 1;
    renderTable();
  });

  // Global UI Listeners (Edit/Delete/Menu)
  $(document).on("click", ".edit-btn", function (e) {
    e.preventDefault();
    window.location.href = `add-product.php?id=${$(this).data("id")}`;
  });

  $(document).on("click", ".delete-btn", function (e) {
    e.preventDefault();
    if (confirm("Are you sure you want to delete this variant?")) {
      window.location.href = `delete-product.php?sku=${$(this).data("sku")}`;
    }
  });

  $(document).on("click", ".more-btn", function (e) {
    e.stopPropagation();
    $(".action-menu").not($(this).next()).hide();
    $(this).next(".action-menu").toggle();
  });
  $(document).click(() => $(".action-menu").hide());

  $(document).on("click", ".quick-restock-btn", function () {
    const sku = $(this).data("sku");
    const inputField = $(`#add-qty-${sku}`);
    const qtyToAdd = parseInt(inputField.val());

    if (!qtyToAdd || qtyToAdd <= 0) {
      alert("Please enter a valid quantity to add.");
      return;
    }

    const btn = $(this);
    btn.prop("disabled", true).text("..."); // Loading state

    // Send AJAX request
    fetch("quick-restock.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ sku: sku, qty: qtyToAdd }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === "success") {
          // 1. Update the visual number immediately
          $(`#stock-display-${sku}`).text(data.new_total);

          // 2. Clear input
          inputField.val("");

          // 3. Update the global "products" array so the main table updates too if we refresh it
          const product = products.find((p) => p.sku === sku);
          if (product) {
            product.quantity = data.new_total;
            renderTable(); // Refresh the main table to show new stock there too
          }

          // 4. Success feedback
          alert(`Success! Added ${qtyToAdd} units.`);
        } else {
          alert("Error: " + data.message);
        }
      })
      .catch((err) => alert("Connection error"))
      .finally(() => {
        btn.prop("disabled", false).text("Restock");
      });
  });

  // Stock Alert Logic
  function renderStockAlerts() {
    const alertBox = $(".collapsible-container");
    const content = alertBox.find(".content");
    const btn = alertBox.find(".collapsible");

    // Filter for items with "Alert" status (<= 25 stock)
    const lowStock = products.filter(
      (p) => getStockStatus(p.quantity).text === "Alert"
    );

    content.empty();

    if (lowStock.length > 0) {
      // Show Warning State
      btn
        .html(`⚠️ Stock Alerts <b>(${lowStock.length})</b>`)
        .addClass("alert-state")
        .removeClass("safe-state");

      let html = '<div class="alert-list">';

      lowStock.forEach((p) => {
        html += `
        <div class="alert-item" style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid #eee;">
            <div class="alert-info">
                <div style="font-weight:bold;">${
                  p.name
                } <span style="color: #aaaaaa;">(${p.sku})</span></div>
                <div style="font-size:12px; color:red;">Current Stock: <b id="stock-display-${
                  p.sku
                }">${p.quantity}</b></div>
            </div>
            
            <div class="alert-actions" style="display:flex; gap:5px; align-items:center;">
                <input type="number" id="add-qty-${p.sku}" placeholder=${
          p.quantity
        } class="form-user-input" style="width:65px; padding:5px; font-size:12px;" min=${
          p.quantity + 1
        }>
                <button type="button" class="btn-small quick-restock-btn" data-sku="${
                  p.sku
                }" style="padding:5px 10px; font-size:12px;">
                    Restock
                </button>
            </div>
        </div>`;
      });

      content.html(html + "</div>");
    } else {
      // Show Safe State
      btn
        .html(`Stock Alerts (0)`)
        .addClass("safe-state")
        .removeClass("alert-state");
      content.html(
        '<div class="empty-alert-msg" style="padding:15px; text-align:center; color:#28a745;">All items stocked.</div>'
      );
    }

    // Toggle logic (Click header to open/close)
    btn.off("click").click(function () {
      $(this).toggleClass("active");
      content.slideToggle(300);
    });
  }
  renderTable();
}

/**
 * Logic for Page 2: Add/Edit Product Form
 */
function initProductForm() {
  let rowCount = 0;

  let colorOpts = '<option value="">-- Color --</option>';
  availableColors.forEach((c) => {
    colorOpts += `<option value="${c.color_name}" data-code="${c.color_code}">${c.color_name}</option>`;
  });
  colorOpts +=
    '<option value="other" style="color:blue; font-weight:bold;">+ Custom</option>';

  // 1. Core Functions
  function addVariantRow() {
    rowCount++;
    const template = document.getElementById("variantRowTemplate");
    const clone = template.content.cloneNode(true);

    let html = $(clone).find("tr").prop("outerHTML");
    html = html
      .replace(/{INDEX}/g, rowCount)
      .replace('id="row-"', `id="row-${rowCount}"`);

    const newRow = $(html);
    newRow.find(".variant-color").html(colorOpts);
    $("#variantTableBody").append(newRow);
    return newRow;
  }

  function updateRowSku(row) {
    const mainCode = $("#mainCode").val().trim().toUpperCase();
    const skuBox = row.find(".sku-display-box");

    const colorSelect = row.find(".variant-color");
    let colorCode =
      colorSelect.val() === "other"
        ? (row.find(".custom-code").val() || "XXX").toUpperCase()
        : colorSelect.find(":selected").data("code") || "XXX";

    let skuHtml = "";
    row.find(".qty-input").each(function () {
      const qty = parseInt($(this).val()) || 0;
      if (qty > 0) {
        const size = $(this).siblings(".size-label").text();
        skuHtml += `<div>${
          mainCode || "..."
        }-${colorCode}-${size} <span style="color:#999">(${qty})</span></div>`;
      }
    });

    skuBox.html(
      skuHtml ||
        '<span style="color:#ccc; font-style:italic;">No sizes selected</span>'
    );
  }

  // 2. Listeners
  $("#addVariantBtn").click(addVariantRow);

  $(document).on("click", ".remove-row-btn", function () {
    if ($(".variant-row").length > 1) $(this).closest("tr").remove();
    else alert("At least one row required.");
  });

  $(document).on("change", ".variant-color", function () {
    const row = $(this).closest("tr");
    const custom = row.find(".custom-color-box");
    const isCustom = $(this).val() === "other";

    custom.toggle(isCustom);
    custom.find("input").prop("required", isCustom);
    updateRowSku(row);
  });

  $(document).on(
    "input",
    "#mainCode, .variant-color, .qty-input, .custom-code",
    function () {
      const row = $(this).closest("tr");
      if (this.id === "mainCode")
        $(".variant-row").each((i, r) => updateRowSku($(r)));
      else updateRowSku(row);
    }
  );

  // Image Preview
  $(document).on("change", ".table-input-file", function () {
    const preview = $(this).siblings(".image-preview-container");
    preview.empty();
    if (this.files.length > 4) {
      alert("Max 4 images.");
      this.value = "";
      return;
    }

    Array.from(this.files).forEach((file) => {
      const reader = new FileReader();
      reader.onload = (e) =>
        preview.append(`<img src="${e.target.result}" class="mini-thumb">`);
      reader.readAsDataURL(file);
    });
  });

  // Switch Toggle Logic (Active/Inactive)
  $(document).on("change", ".status-checkbox", function () {
    const item = $(this).closest(".inventory-item");
    const isChecked = $(this).is(":checked");
    item.find(".status-value").val(isChecked ? "Active" : "Inactive");
    item
      .find(".status-label")
      .text(isChecked ? "Active" : "Inactive")
      .css("color", isChecked ? "#28a745" : "#ccc");
  });

  // 3. Pre-fill Data (Edit Mode)
  if (window.currentProduct && window.currentProduct.product_id) {
    const p = window.currentProduct;
    $("#mainName").val(p.name);
    $("#mainCode").val(p.product_code);
    $("input[name='price']").val(p.price);
    $("select[name='category']").val(p.category);
    $("select[name='audience']").val(p.audience_type);
    $("textarea[name='description']").val(p.description);

    if (!$("#product_id").length)
      $("form").append(
        `<input type="hidden" name="product_id" value="${p.product_id}">`
      );

    if (p.variants && p.variants.length > 0) {
      p.variants.forEach((group) => {
        const row = addVariantRow();
        row.find(".variant-color").val(group.color_name);
        row.find(".variant-status").val(group.status || "Active");

        // Fill Sizes
        if (group.sizes) {
          for (const [size, data] of Object.entries(group.sizes)) {
            const sizeGroup = row.find(".inventory-item").filter(function () {
              return $(this).find(".size-label").text().trim() === size;
            });

            if (sizeGroup.length) {
              sizeGroup.find(".qty-input").val(data.qty);
              if (data.id) sizeGroup.find(".id-input").val(data.id);

              // Set Status Switch
              const statusVal = data.status || "Active";
              sizeGroup.find(".status-value").val(statusVal);
              sizeGroup
                .find(".status-checkbox")
                .prop("checked", statusVal === "Active");
              sizeGroup
                .find(".status-label")
                .text(statusVal)
                .css("color", statusVal === "Active" ? "#28a745" : "#ccc");
            }
          }
        }

        // Fill Images
        if (group.images) {
          const preview = row.find(".image-preview-container");
          group.images.forEach((url) =>
            preview.append(`<img src="${url}" class="mini-thumb">`)
          );
          row.find(".table-input-file").removeAttr("required");
        }
        updateRowSku(row);
      });
    } else {
      addVariantRow();
    }
  } else {
    addVariantRow();
  }
}

//  3. MAIN EXECUTION
$(document).ready(function () {
  if ($("#productTableBody").length) {
    initProductList();
  }
  if ($("#variantTableBody").length) {
    initProductForm();
  }
});

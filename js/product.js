$(document).ready(function () {
  // --- GLOBAL DATA ---
  let products = window.dbProducts || [];
  let availableColors = window.dbColors || [];

  // --- HELPER FUNCTIONS ---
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

  //  PAGE 1: PRODUCT LIST
  if ($("#productTableBody").length) {
    const filterSelect = $("#filterColor");
    filterSelect.html('<option value="">All</option>');
    availableColors.sort((a, b) => a.color_name.localeCompare(b.color_name));
    availableColors.forEach((c) => {
      filterSelect.append(
        `<option value="${c.color_name}">${c.color_name}</option>`
      );
    });

    let currentPage = 1;

    function renderTable() {
      const tbody = $("#productTableBody");
      tbody.empty();

      const dropdownVal = $("#rowsPerPage").val();
      const limit = dropdownVal ? parseInt(dropdownVal) : 10;
      const filterAudience = $("#filterAudience").val();
      const filterCategory = $("#filterCategory").val();
      const filterSize = $("#filterSize").val();
      const filterColor = $("#filterColor").val();
      const filterStock = $("#filterStock").val();
      const filterStatus = $("#filterStatus").val();
      const filteredProducts = products.filter((p) => {
        const stockInfo = getStockStatus(p.quantity);
        return (
          (filterAudience === "" || p.audience === filterAudience) &&
          (filterCategory === "" || p.category === filterCategory) &&
          (filterColor === "" || p.color === filterColor) &&
          (filterSize === "" || p.size === filterSize) &&
          (filterStock === "" || stockInfo.text === filterStock) &&
          (filterStatus === "" || (p.status || "Active") === filterStatus)
        );
      });

      const totalItems = filteredProducts.length;
      const totalPages = Math.ceil(totalItems / limit);

      if (currentPage > totalPages) currentPage = 1;
      if (currentPage < 1 && totalItems > 0) currentPage = 1;

      const startIndex = (currentPage - 1) * limit;
      const endIndex = startIndex + limit;
      const displayedProducts = filteredProducts.slice(startIndex, endIndex);

      let startRange = 0;
      let endRange = 0;

      if (totalItems > 0) {
        startRange = startIndex + 1;
        endRange = startIndex + displayedProducts.length;
      }
      $("#totalItems").text(`${startRange}-${endRange} of ${totalItems}`);

      if (displayedProducts.length === 0) {
        tbody.html(
          '<tr><td colspan="12" style="text-align:center; padding:20px; color:#999;">No products found</td></tr>'
        );
      } else {
        displayedProducts.forEach((p) => {
          const stockInfo = getStockStatus(p.quantity);
          const statusInfo = getProductStatus(p.status);
          const imgHtml = p.image
            ? `<img src="${p.image}" class="product-thumbnail">`
            : `<div class="thumbnail-placeholder"></div>`;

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
                   <button type="button" class="delete-btn" data-sku="${p.sku}">Delete Variant</button>
                  </div>
              </td>
            </tr>
          `;
          tbody.append(row);
        });
      }
      renderPaginationUI(totalPages);
    }

    function renderPaginationUI(totalPages) {
      const container = $("#paginationContainer");
      container.empty();

      if (totalPages <= 1) return;

      // Prev Button
      const prevDisabled = currentPage === 1 ? "disabled" : "";
      container.append(
        `<button class="page-btn prev-page" ${prevDisabled}>&lt;</button>`
      );

      const pagesToShow = [];
      if (totalPages <= 7) {
        for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
      } else {
        pagesToShow.push(1);
        if (currentPage > 4) {
          pagesToShow.push("...");
        }

        let start = Math.max(2, currentPage - 1);
        let end = Math.min(totalPages - 1, currentPage + 1);

        if (currentPage < 4) {
          start = 2;
          end = 4;
        }
        if (currentPage > totalPages - 3) {
          start = totalPages - 3;
          end = totalPages - 1;
        }
        for (let i = start; i <= end; i++) {
          if (i > 1 && i < totalPages) pagesToShow.push(i);
        }
        if (currentPage < totalPages - 3) {
          pagesToShow.push("...");
        }
        if (totalPages > 1) pagesToShow.push(totalPages);
      }

      const uniquePages = [...new Set(pagesToShow)];

      uniquePages.forEach((p) => {
        if (p === "...") {
          container.append(`<span class="page-dots">•••</span>`);
        } else {
          const activeClass = p === currentPage ? "active" : "";
          container.append(
            `<button class="page-btn page-num ${activeClass}" data-page="${p}">${p}</button>`
          );
        }
      });
      const nextDisabled = currentPage === totalPages ? "disabled" : "";
      container.append(
        `<button class="page-btn next-page" ${nextDisabled}>&gt;</button>`
      );
    }

    // 4. Event Listeners
    $(document).on("change", ".status-checkbox", function () {
      const container = $(this).closest(".inventory-item");
      const hiddenInput = container.find(".status-value");
      const label = container.find(".status-label");

      if ($(this).is(":checked")) {
        hiddenInput.val("Active");
        label.text("Active").css("color", "#28a745"); // Green
      } else {
        hiddenInput.val("Inactive");
        label.text("Inactive").css("color", "#ccc"); // Grey
      }
    });

    function changePage(newPage) {
      currentPage = newPage;
      renderTable();
      $("html, body").animate({ scrollTop: 0 }, "fast");
    }

    $("#rowsPerPage").on("change", function () {
      changePage(1);
    });

    $(document).on("click", ".page-num", function () {
      changePage(parseInt($(this).data("page")));
    });

    $(document).on("click", ".prev-page", function () {
      if (currentPage > 1) {
        changePage(currentPage - 1);
      }
    });

    $(document).on("click", ".next-page", function () {
      const dropdownVal = $("#rowsPerPage").val();
      const limit = dropdownVal ? parseInt(dropdownVal) : 10;
      const totalPages = Math.ceil(products.length / limit);

      if (currentPage < totalPages) {
        changePage(currentPage + 1);
      }
    });

    $(
      "#filterAudience, #filterCategory, #filterSize, #filterColor, #filterStock, #filterStatus"
    ).on("change", function () {
      currentPage = 1;
      renderTable();
    });

    function renderStockAlerts() {
      const alertContent = $(".collapsible-container .content");
      const alertButton = $(".collapsible");

      const lowStockItems = products.filter((p) => {
        return getStockStatus(p.quantity).text === "Alert";
      });
      alertContent.empty();

      if (lowStockItems.length > 0) {
        alertButton.html(`⚠️ Stock Alerts <b>(${lowStockItems.length})</b>`);
        alertButton.removeClass("safe-state").addClass("alert-state");

        let html = '<div class="alert-list">';
        lowStockItems.forEach((p) => {
          html += `
          <div class="alert-item">
              <div class="alert-info">
                  <div class="alert-info-title">${p.name} <span class="alert-sku">(${p.sku})</span></div>
                  <div class="alert-sub-text">${p.category} • ${p.size} • ${p.color}</div>
              </div>
              <div class="alert-actions">
                  Stock left: ${p.quantity}
                  <button class="btn-small edit-btn" data-id="${p.product_id}">Restock</button>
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
    renderTable();
    renderStockAlerts();

    // Other Global Listeners
    $(document).on("click", ".edit-btn", function (e) {
      e.preventDefault();
      const idToEdit = $(this).data("id");
      window.location.href = `add-product.php?id=${idToEdit}`;
    });

    $(document).on("click", ".delete-btn", function (e) {
      e.preventDefault();
      const skuToDelete = $(this).data("sku");
      if (confirm("Are you sure you want to delete this variant?")) {
        window.location.href = `delete-product.php?sku=${skuToDelete}`;
      }
    });

    $(document).on("click", ".more-btn", function (e) {
      e.stopPropagation();
      $(".action-menu").not($(this).next()).hide();
      $(this).next(".action-menu").toggle();
    });
    $(document).click(() => $(".action-menu").hide());

    $(".collapsible").click(function () {
      $(this).toggleClass("active");
      const content = $(this).next();
      content.is(":visible") ? content.slideUp(300) : content.slideDown(300);
    });
  }

  //  PAGE 2: ADD/EDIT PRODUCT (Master-Detail Form)
  if ($("#variantTableBody").length) {
    let rowCount = 0;
    let cachedColorOptions = '<option value="">-- Color --</option>';
    availableColors.forEach((c) => {
      cachedColorOptions += `<option value="${c.color_name}" data-code="${c.color_code}">${c.color_name}</option>`;
    });
    cachedColorOptions +=
      '<option value="other" style="color:blue; font-weight:bold;">+ Custom</option>';

    // 1. Add Row Function
    function addVariantRow() {
      rowCount++;
      const template = document.getElementById("variantRowTemplate");
      const clone = template.content.cloneNode(true);

      let html = $(clone).find("tr").prop("outerHTML");
      html = html.replace(/{INDEX}/g, rowCount);
      html = html.replace('id="row-"', `id="row-${rowCount}"`);

      const newRow = $(html);

      // USE THE CACHED STRING HERE
      newRow.find(".variant-color").html(cachedColorOptions);

      $("#variantTableBody").append(newRow);
      return newRow;
    }

    // 2. Image Preview
    $(document).on("change", ".table-input-file", function () {
      const fileInput = this;
      const previewContainer = $(this).siblings(".image-preview-container");
      previewContainer.empty();

      if (fileInput.files.length > 4) {
        alert("Maximum 4 images allowed.");
        fileInput.value = "";
        return;
      }

      Array.from(fileInput.files).forEach((file) => {
        const reader = new FileReader();
        reader.onload = function (e) {
          previewContainer.append(
            `<img src="${e.target.result}" class="mini-thumb">`
          );
        };
        reader.readAsDataURL(file);
      });
    });

    // 3. SKU Calculator
    function updateRowSku(row) {
      const mainCode = $("#mainCode").val().trim().toUpperCase();
      const skuBox = row.find(".sku-display-box");

      let colorCode = "XXX";
      const colorSelect = row.find(".variant-color");
      if (colorSelect.val() === "other") {
        const customVal = row.find(".custom-code").val();
        if (customVal) colorCode = customVal.toUpperCase();
      } else {
        colorCode = colorSelect.find(":selected").data("code") || "XXX";
      }

      let skuListHtml = "";
      let hasSelection = false;

      row.find(".qty-input").each(function () {
        const qty = parseInt($(this).val()) || 0;
        if (qty > 0) {
          hasSelection = true;
          const size = $(this).siblings(".size-tag").text();

          if (mainCode) {
            skuListHtml += `<div>${mainCode}-${colorCode}-${size} <span style="color:#999">(${qty})</span></div>`;
          } else {
            skuListHtml += `<div>...-${colorCode}-${size}</div>`;
          }
        }
      });

      if (hasSelection) {
        skuBox.html(skuListHtml);
      } else {
        skuBox.html(
          '<span style="color:#ccc; font-style:italic;">No sizes selected</span>'
        );
      }
    }

    // 4. Listeners
    $("#addVariantBtn").click(function () {
      addVariantRow();
    });

    $(document).on("click", ".remove-row-btn", function () {
      if ($(".variant-row").length > 1) $(this).closest("tr").remove();
      else alert("At least one variant row is required.");
    });

    $(document).on("change", ".variant-color", function () {
      const row = $(this).closest("tr");
      const customBox = row.find(".custom-color-box");
      if ($(this).val() === "other") {
        customBox.css("display", "flex");
        customBox.find("input").prop("required", true);
      } else {
        customBox.hide();
        customBox.find("input").prop("required", false);
      }
      updateRowSku(row);
    });

    $("#mainCode").on("input", function () {
      $(".variant-row").each(function () {
        updateRowSku($(this));
      });
    });

    $(document).on(
      "change input",
      ".variant-color, .qty-input, .custom-code",
      function () {
        updateRowSku($(this).closest("tr"));
      }
    );

    // 4. Listeners

    // --- NEW: TOGGLE SWITCH LISTENER ---
    $(document).on("change", ".status-checkbox", function () {
      // 1. Find the container for this specific switch
      const container = $(this).closest(".inventory-item");

      // 2. Find the hidden input (for database) and the label (for display)
      const hiddenInput = container.find(".status-value");
      const label = container.find(".status-label");

      // 3. Update them based on the checkbox state
      if ($(this).is(":checked")) {
        // Switch is ON -> Active
        hiddenInput.val("Active");
        label.text("Active").css("color", "#28a745"); // Green
      } else {
        // Switch is OFF -> Inactive
        hiddenInput.val("Inactive");
        label.text("Inactive").css("color", "#ccc"); // Grey
      }
    });

    // ... (Your existing listeners for buttons/pagination go below here) ...

    // 5. PRE-FILL DATA (Edit Mode)
    if (window.currentProduct && window.currentProduct.product_id) {
      const p = window.currentProduct;

      $("#mainName").val(p.name);
      $("#mainCode").val(p.product_code);
      $("input[name='price']").val(p.price);
      $("select[name='category']").val(p.category);
      $("select[name='audience']").val(p.audience_type);
      $("textarea[name='description']").val(p.description);

      if ($("#product_id").length === 0) {
        $("form").append(
          `<input type="hidden" name="product_id" value="${p.product_id}">`
        );
      }

      if (p.variants && p.variants.length > 0) {
        p.variants.forEach((group) => {
          const row = addVariantRow();
          row.find(".variant-color").val(group.color_name);
          row.find(".variant-status").val(group.status || "Active");
          if (group.sizes) {
            for (const [size, data] of Object.entries(group.sizes)) {
              const sizeGroup = row.find(".inventory-item").filter(function () {
                return $(this).find(".size-label").text().trim() === size;
              });

              if (sizeGroup.length > 0) {
                sizeGroup.find(".qty-input").val(data.qty);
                if (data.id) sizeGroup.find(".id-input").val(data.id);
                if (data.status) {
                  const statusVal = data.status;
                  sizeGroup.find(".status-value").val(statusVal);

                  const checkbox = sizeGroup.find(".status-checkbox");
                  const label = sizeGroup.find(".status-label");

                  if (statusVal === "Active") {
                    checkbox.prop("checked", true);
                    label.text("Active").css("color", "#28a745");
                  } else {
                    checkbox.prop("checked", false);
                    label.text("Inactive").css("color", "#ccc");
                  }
                }
              }
            }
          }

          // 4. Set Images
          if (group.images && group.images.length > 0) {
            const previewContainer = row.find(".image-preview-container");
            group.images.forEach((url) => {
              previewContainer.append(`<img src="${url}" class="mini-thumb">`);
            });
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
});

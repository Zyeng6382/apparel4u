$(document).ready(function () {
  // 1. DATA INITIALIZATION (Local Storage)
  let products = JSON.parse(localStorage.getItem("myProducts")) || [
    {
      sku: "EEV-001",
      name: "Eevee Hoodie",
      category: "Topwear",
      color: "Blue",
      size: "M",
      audience: "Women",
      price: "79.90",
      quantity: 50,
      status: "Active",
      image: "",
    },
    {
      sku: "PIK-002",
      name: "Pikachu Hoodie",
      category: "Topwear",
      color: "White",
      size: "L",
      audience: "Men",
      price: "99.90",
      quantity: 10,
      status: "Inactive",
      image: "",
    },
  ];

  let availableColors = JSON.parse(localStorage.getItem("myColors")) || [
    "Black",
    "White",
    "Red",
    "Blue",
    "Green",
    "Grey",
  ];

  // 2. HELPER FUNCTIONS
  function saveData() {
    localStorage.setItem("myProducts", JSON.stringify(products));
    localStorage.setItem("myColors", JSON.stringify(availableColors));
  }

  function getStockStatus(qty) {
    if (qty <= 10) return { text: "Alert", class: "status-alert" };
    if (qty <= 25) return { text: "Attention", class: "status-attention" };
    return { text: "Stocked", class: "status-stocked" };
  }

  // 3. PAGE SPECIFIC: PRODUCT LIST
  if ($("#productTableBody").length) {
    // --- A. Populate Filter Dropdowns ---
    const filterSelect = $("#filterColor");
    filterSelect.html('<option value="">All</option>');
    availableColors.sort();
    availableColors.forEach((c) =>
      filterSelect.append(`<option value="${c}">${c}</option>`)
    );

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

        // Product Status Badge (Active/Inactive)
        // Default to Active if undefined (fixes old data)
        const isActive = (p.status || "Active") === "Active";
        const statusBadge = isActive
          ? `<span class="status-tag status-stocked">Active</span>`
          : `<span class="status-tag status-alert">Inactive</span>`;

        const imgHtml = p.image
          ? `<img src="${p.image}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">`
          : `<div style="width:40px; height:40px; background:#eee; border-radius:4px;"></div>`;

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
               <button class="more-btn">⋮</button>
               <div class="action-menu">
                 <button class="edit-btn" data-sku="${p.sku}">Edit</button>
                 <button class="delete-btn" data-sku="${p.sku}">Delete</button>
               </div>
            </td>
          </tr>
        `;
        tbody.append(row);
      });

      $("#totalItems").text(filteredProducts.length);
    }

    // --- C. Render Stock Alerts (Collapsible Content) ---
    function renderStockAlerts() {
      const alertContent = $(".collapsible-container .content");
      const alertButton = $(".collapsible");

      // Filter items with Low Stock
      const lowStockItems = products.filter((p) => parseInt(p.quantity) <= 10);

      alertContent.empty();

      if (lowStockItems.length > 0) {
        alertButton.html(`⚠️ Stock Alerts <b>(${lowStockItems.length})</b>`);
        alertButton.removeClass("safe-state").addClass("alert-state");
        let html =
          '<div class="alert-list" style="display:flex; flex-direction:column;">';
        lowStockItems.forEach((p) => {
          html += `
            <div class="alert-item" style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-bottom:1px solid #ddd; background: white;">
                <div class="info">
                    <div style="font-weight:bold; font-size:14px;">${p.name} <span style="color:#888; font-weight:normal;">(${p.sku})</span></div>
                    <div style="font-size:12px; color:#666;">${p.category} • ${p.size} • ${p.color}</div>
                </div>
                <div class="actions" style="display:flex; align-items:center; gap:10px;">
                    <span class="refill-status">Only ${p.quantity} Left</span>
                    <button class="btn-small edit-btn" data-sku="${p.sku}">Refill</button>
                </div>
            </div>`;
        });
        html += "</div>";
        alertContent.html(html);
      } else {
        alertButton.html(`Stock Alerts (0)`);
        alertButton.removeClass("alert-state").addClass("safe-state");
        alertContent.html(
          '<div class="empty-alert-msg">All items are well stocked.</div>'
        );
      }
    }

    // --- D. Initial Load Calls ---
    renderTable();
    renderStockAlerts();

    // --- E. Event Listeners ---

    // Filter Change
    $("#filterAudience, #filterCategory, #filterSize, #filterColor").on(
      "change",
      renderTable
    );

    // Edit Button
    $(document).on("click", ".edit-btn", function () {
      const skuToEdit = $(this).data("sku");
      window.location.href = `add-product.php?sku=${skuToEdit}`;
    });

    // Delete Button
    $(document).on("click", ".delete-btn", function () {
      const skuToDelete = $(this).data("sku");
      if (confirm("Delete this product?")) {
        const actualIndex = products.findIndex((p) => p.sku === skuToDelete);
        if (actualIndex > -1) {
          products.splice(actualIndex, 1);
          saveData();
          renderTable();
          renderStockAlerts(); // Update alerts too
        }
      }
    });

    // Action Menu Toggle
    $(document).on("click", ".more-btn", function (e) {
      e.stopPropagation();
      $(".action-menu").not($(this).next()).hide();
      $(this).next(".action-menu").toggle();
    });
    $(document).click(() => $(".action-menu").hide());

    // Collapsible Toggle Animation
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

  // 4. PAGE SPECIFIC: ADD/EDIT PRODUCT
  if ($("#newColor").length) {
    // A. Setup Color Dropdown
    function refreshColors() {
      const select = $("#newColor");
      select.empty();
      availableColors.sort();
      availableColors.forEach((c) =>
        select.append(`<option value="${c}">${c}</option>`)
      );
    }
    refreshColors();

    // B. Add New Custom Color
    $("#addColorBtn").click(function (e) {
      e.preventDefault();
      const newC = $("#customColorInput").val().trim();
      const formatted = newC.charAt(0).toUpperCase() + newC.slice(1);

      if (formatted && !availableColors.includes(formatted)) {
        availableColors.push(formatted);
        saveData();
        refreshColors();
        $("#newColor").val(formatted);
        $("#customColorInput").val("");
      } else {
        alert("Color exists or invalid.");
      }
    });

    // C. Handle Image Upload
    let base64ImageString = "";
    $("#productImageInput").change(function () {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function (e) {
          $("#imagePreview").attr("src", e.target.result).show();
          $("#uploadPlaceholder").hide();
          base64ImageString = e.target.result;
        };
        reader.readAsDataURL(file);
      }
    });

    // D. CHECK FOR EDIT MODE
    const urlParams = new URLSearchParams(window.location.search);
    const editSku = urlParams.get("sku");

    if (editSku) {
      const p = products.find((prod) => prod.sku === editSku);
      if (p) {
        $("h2").text("Edit Product: " + p.name);
        $("#saveProductBtn").text("Update Product");

        // Fill Fields
        $("#newSku").val(p.sku).prop("disabled", true);
        $("#newName").val(p.name);
        $("#newCategory").val(p.category);

        if (availableColors.includes(p.color)) {
          $("#newColor").val(p.color);
        }

        $("#newSize").val(p.size);
        $("#newAudience").val(p.audience);
        $("#newPrice").val(p.price);
        $("#newQty").val(p.quantity);
        $("#newStatus").val(p.status || "Active"); // Load status

        if (p.image) {
          base64ImageString = p.image;
          $("#imagePreview").attr("src", p.image).show();
          $("#uploadPlaceholder").hide();
        }
      }
    }

    // E. SAVE BUTTON LOGIC
    $("#saveProductBtn").click(function () {
      const newProduct = {
        sku: editSku ? editSku : $("#newSku").val(), // Use edited SKU if in edit mode
        name: $("#newName").val(),
        category: $("#newCategory").val(),
        color: $("#newColor").val(),
        size: $("#newSize").val(),
        audience: $("#newAudience").val(),
        price: parseFloat($("#newPrice").val()).toFixed(2),
        quantity: parseInt($("#newQty").val()) || 0,
        status: $("#newStatus").val(),
        image: base64ImageString,
      };

      if (!newProduct.name) {
        alert("Please fill in Name.");
        return;
      }

      if (editSku) {
        // UPDATE Existing
        const index = products.findIndex((p) => p.sku === editSku);
        if (index > -1) {
          products[index] = newProduct;
          alert("Product Updated!");
        }
      } else {
        // CREATE New
        if (products.some((p) => p.sku === newProduct.sku)) {
          alert("Error: SKU already exists!");
          return;
        }
        products.push(newProduct);
        alert("Product Saved!");
      }

      saveData();
      window.location.href = "products.php";
    });
  }

  // 5. GLOBAL HEADER LOGIC (Search & Profile)
  // Search Bar (Instant Filter)
  $("#tableSearch").on("keyup search input", function () {
    var value = $(this).val().toLowerCase();
    $("#productTableBody tr").filter(function () {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
    });
  });

  // Profile Dropdown
  $("#profileTrigger").click(function (e) {
    e.stopPropagation();
    $("#profileDropdown").toggle();
  });

  $("#logoutBtn").click(() => {
    alert("Logging out...");
    location.reload();
  });
});

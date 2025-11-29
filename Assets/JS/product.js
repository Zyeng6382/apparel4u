$(document).ready(function () {
  // --- 1. LOAD DATA FROM DB ---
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

  // --- 2. HELPERS ---
  function saveData() {
    localStorage.setItem("myProducts", JSON.stringify(products));
    localStorage.setItem("myColors", JSON.stringify(availableColors));
  }

  function getStatus(qty) {
    if (qty <= 10) return { text: "Alert", class: "status-alert" };
    if (qty <= 25) return { text: "Attention", class: "status-attention" };
    return { text: "Stocked", class: "status-stocked" };
  }

  // --- 3. LOGIC FOR PRODUCTS PAGE (List View) ---
  if ($("#productTableBody").length) {
    // Populate Filter
    const filterSelect = $("#filterColor");
    filterSelect.html('<option value="">All</option>');
    availableColors.sort();
    availableColors.forEach((c) =>
      filterSelect.append(`<option value="${c}">${c}</option>`)
    );

    function renderTable() {
      const tbody = $("#productTableBody");
      tbody.empty();

      const filterAudience = $("#filterAudience").val();
      const filterCategory = $("#filterCategory").val();
      const filterSize = $("#filterSize").val();
      const filterColor = $("#filterColor").val();

      const filteredProducts = products.filter((p) => {
        const matchAudience =
          filterAudience === "" || p.audience === filterAudience;
        const matchCategory =
          filterCategory === "" || p.category === filterCategory;
        const matchColor = filterColor === "" || p.color === filterColor;
        const matchSize = filterSize === "" || p.size === filterSize;
        return matchAudience && matchCategory && matchColor && matchSize;
      });

      filteredProducts.forEach((p) => {
        const status = getStatus(p.quantity);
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
                        <td><span class="status-tag ${status.class}">${status.text}</span></td>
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

    renderTable();

    // Filters Change
    $("#filterAudience, #filterCategory, #filterSize, #filterColor").on(
      "change",
      renderTable
    );

    // --- EDIT CLICK LISTENER ---
    $(document).on("click", ".edit-btn", function () {
      const skuToEdit = $(this).data("sku");
      window.location.href = `add-product.php?sku=${skuToEdit}`;
    });

    // Delete Logic
    $(document).on("click", ".delete-btn", function () {
      const skuToDelete = $(this).data("sku");
      if (confirm("Delete this product?")) {
        const actualIndex = products.findIndex((p) => p.sku === skuToDelete);
        if (actualIndex > -1) {
          products.splice(actualIndex, 1);
          saveData();
          renderTable();
        }
      }
    });

    // UI Toggles
    $(document).on("click", ".more-btn", function (e) {
      e.stopPropagation();
      $(".action-menu").not($(this).next()).hide();
      $(this).next(".action-menu").toggle();
    });
    $(document).click(() => $(".action-menu").hide());

    $("#profileTrigger").click(function (e) {
      e.stopPropagation();
      $("#profileDropdown").toggle();
    });
    $("#logoutBtn").click(() => {
      alert("Logging out...");
      location.reload();
    });
  }

  // --- 4. LOGIC FOR ADD/EDIT PRODUCT PAGE ---
  if ($("#newColor").length) {
    // A. Setup Colors
    function refreshColors() {
      const select = $("#newColor");
      select.empty();
      availableColors.sort();
      availableColors.forEach((c) =>
        select.append(`<option value="${c}">${c}</option>`)
      );
    }
    refreshColors();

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

    // B. Handle Image Upload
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

    // Collapsible Logic
    var coll = document.getElementsByClassName("collapsible");
    var i;

    for (i = 0; i < coll.length; i++) {
      coll[i].addEventListener("click", function () {
        this.classList.toggle("active");
        var content = this.nextElementSibling;
        if (content.style.display === "block") {
          content.style.display = "none";
        } else {
          content.style.display = "block";
        }
      });
    }

    // --- C. CHECK FOR EDIT MODE (The Magic Part) ---
    // Get the 'sku' from the URL (e.g., ?sku=EEV-001)
    const urlParams = new URLSearchParams(window.location.search);
    const editSku = urlParams.get("sku");

    if (editSku) {
      // 1. Find the product
      const p = products.find((prod) => prod.sku === editSku);

      if (p) {
        // 2. Change Title and Button text
        $("h2").text("Edit Product: " + p.name);
        $("#saveProductBtn").text("Update Product");

        // 3. Fill the Form
        $("#newSku").val(p.sku).prop("disabled", true); // Lock SKU so they can't break links
        $("#newName").val(p.name);
        $("#newCategory").val(p.category);

        // If color exists in list, select it. If not, it might be an old data issue.
        if (availableColors.includes(p.color)) {
          $("#newColor").val(p.color);
        }

        $("#newSize").val(p.size);
        $("#newAudience").val(p.audience);
        $("#newPrice").val(p.price);
        $("#newQty").val(p.quantity);

        // 4. Show Image if exists
        if (p.image) {
          base64ImageString = p.image; // Keep existing image string
          $("#imagePreview").attr("src", p.image).show();
          $("#uploadPlaceholder").hide();
        }
      }
    }

    // --- D. SAVE / UPDATE LOGIC ---
    $("#saveProductBtn").click(function () {
      const newProduct = {
        sku: $("#newSku").val(), // Note: If disabled, we might need editSku variable
        name: $("#newName").val(),
        category: $("#newCategory").val(),
        color: $("#newColor").val(),
        size: $("#newSize").val(),
        audience: $("#newAudience").val(),
        price: parseFloat($("#newPrice").val()).toFixed(2),
        quantity: parseInt($("#newQty").val()) || 0,
        image: base64ImageString,
      };

      if (!newProduct.name) {
        alert("Please fill in Name.");
        return;
      }

      if (editSku) {
        // UPDATE EXISTING
        const index = products.findIndex((p) => p.sku === editSku);
        if (index > -1) {
          // Ensure SKU stays same even if they tried to hack-enable the input
          newProduct.sku = editSku;
          products[index] = newProduct;
          alert("Product Updated!");
        }
      } else {
        // CREATE NEW
        // Check for duplicate SKU first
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
});

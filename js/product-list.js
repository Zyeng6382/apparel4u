$(document).ready(function () {
  // LOGIC A: GRID VIEW
  function initGridSystem() {
    let currentPage = 1;
    let rowsPerPage = 12;

    function formatDate(dateString) {
      if (!dateString) return "";
      const date = new Date(dateString);
      return date.toLocaleDateString("en-GB", {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
    }

    function renderGrid() {
      const gridContainer = $("#productGridContainer");
      gridContainer.empty();
      const searchTerm = $("#searchInput").val();
      const filters = {
        aud: $("#filterAudience").val(),
        cat: $("#filterCategory").val(),
        priceMin: parseFloat($("#filterPriceMin").val()) || 0,
        priceMax: parseFloat($("#filterPriceMax").val()) || Infinity,
      };

      let processingList = window.dbProducts || [];
      processingList = getOmniSearchProducts(processingList, searchTerm);
      const uniqueProductsMap = new Map();

      processingList.forEach((p) => {
        const pPrice = parseFloat(p.price);
        const matches =
          (!filters.aud || p.audience === filters.aud) &&
          (!filters.cat || p.category === filters.cat) &&
          pPrice >= filters.priceMin &&
          pPrice <= filters.priceMax;

        if (matches) {
          if (!uniqueProductsMap.has(p.product_id)) {
            uniqueProductsMap.set(p.product_id, p);
          }
        }
      });

      let filteredProducts = Array.from(uniqueProductsMap.values());
      const searchNum = parseFloat(searchTerm);
      const isNumericSearch = !isNaN(searchNum) && searchTerm.trim() !== "";

      if (isNumericSearch) {
        filteredProducts.sort(
          (a, b) => parseInt(b.quantity) - parseInt(a.quantity)
        );
      } else {
        filteredProducts.sort((a, b) => b.product_id - a.product_id);
      }

      const startIdx = (currentPage - 1) * rowsPerPage;
      const pageData = filteredProducts.slice(startIdx, startIdx + rowsPerPage);

      if (pageData.length === 0) {
        gridContainer.html(
          '<div class="no-items-msg">No products found matching your filters.</div>'
        );
      } else {
        pageData.forEach((p) => {
          const imgHtml = p.image
            ? `<img src="${p.image}" alt="${p.name}">`
            : `<div class="card-placeholder"><i class="fas fa-camera"></i></div>`;

          const cardHtml = `
            <div class="product-card" data-id="${p.product_id}">
               <div class="card-image">${imgHtml}</div>
               <div class="card-details">
                  <div style="display:flex; justify-content:space-between; color:#999; font-size:11px;">
                      <span class="card-category">${p.audience} · ${
            p.category
          }</span>
                      <span class="card-date" style="white-space:nowrap;"><i class="far fa-clock"></i> ${formatDate(
                        p.date_created
                      )}</span>
                  </div>
                  <h3 class="card-title">${p.name}</h3>
                  <div>RM ${parseFloat(p.price).toFixed(2)}</div>
               </div>
            </div>
          `;
          gridContainer.append(cardHtml);
        });
      }

      if (typeof renderPagination === "function") {
        renderPagination(
          currentPage,
          filteredProducts.length,
          rowsPerPage,
          "#paginationContainer"
        );
      }
    }

    // Grid Listeners
    $("#searchInput").on("keyup input", function () {
      currentPage = 1;
      renderGrid();
    });

    $("#rowsPerPage").change(function () {
      rowsPerPage = parseInt($(this).val());
      currentPage = 1;
      renderGrid();
    });

    $(document).on("click", ".product-card", function () {
      const pid = $(this).data("id");
      window.location.href = `add-product.php?id=${pid}`;
    });

    $("#filterAudience, #filterCategory, #filterPriceMin, #filterPriceMax").on(
      "change input",
      function () {
        currentPage = 1;
        renderGrid();
      }
    );

    // Pagination Listeners
    $(document).on("click", ".page-num", function () {
      currentPage = parseInt($(this).data("page"));
      renderGrid();
    });
    $(document).on("click", ".prev-page", function () {
      if (currentPage > 1) {
        currentPage--;
        renderGrid();
      }
    });
    $(document).on("click", ".next-page", function () {
      currentPage++;
      renderGrid();
    });

    renderGrid();
  }

  // LOGIC B: TABLE VIEW (For stocks.php
  function initTableSystem() {
    let currentPage = 1;
    let rowsPerPage = 10;

    const filterSelect = $("#filterColor");
    filterSelect.html('<option value="">All</option>');
    if (window.availableColors) {
      window.availableColors.sort((a, b) =>
        a.color_name.localeCompare(b.color_name)
      );
      window.availableColors.forEach((c) =>
        filterSelect.append(
          `<option value="${c.color_name}">${c.color_name}</option>`
        )
      );
    }

    // --- STOCK ALERT LOGIC ---
    function renderStockAlerts() {
      const alertBox = $(".collapsible-container");
      const content = alertBox.find(".content");
      const btn = alertBox.find(".collapsible");
      const products = window.dbProducts || [];
      const lowStock = products.filter(
        (p) => getStockStatus(p.quantity).text === "Alert"
      );

      content.empty();

      if (lowStock.length > 0) {
        btn
          .html(`⚠️ Stock Alerts <b>(${lowStock.length})</b>`)
          .addClass("alert-state")
          .removeClass("safe-state");

        let html = '<div class="alert-list">';

        lowStock.forEach((p) => {
          html += `
          <div class="alert-item" style="display:flex; justify-content:space-between; align-items:center; padding:10px; border-bottom:1px solid #eee;">
              <div class="alert-info">
                  <div style="font-weight:bold;">${p.name} <span style="color: #aaaaaa;">(${p.sku})</span></div>
                  <div style="font-size:12px; color:red;">Current Stock: <b id="stock-display-${p.sku}">${p.quantity}</b></div>
              </div>
              
              <div class="alert-actions" style="display:flex; gap:5px; align-items:center;">
                  <input type="number" id="add-qty-${p.sku}" placeholder="qty to add" class="form-user-input" style="width:79px; padding:5px; font-size:12px;" min="1">
                  <button type="button" class="btn-small quick-restock-btn" data-sku="${p.sku}" style="padding:5px 10px; font-size:12px;">
                      Restock
                  </button>
              </div>
          </div>`;
        });
        content.html(html + "</div>");
      } else {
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

      // Quick Restock Listener (Inside function to ensure it binds to new elements)
      $(".quick-restock-btn")
        .off("click")
        .on("click", function () {
          const sku = $(this).data("sku");
          const inputField = $(`#add-qty-${sku}`);
          const qtyToAdd = parseInt(inputField.val());

          if (!qtyToAdd || qtyToAdd <= 0) {
            alert("Please enter a valid quantity.");
            return;
          }

          const btn = $(this);
          btn.prop("disabled", true).text("...");

          fetch("quick-restock.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ sku: sku, qty: qtyToAdd }),
          })
            .then((response) => response.json())
            .then((data) => {
              if (data.status === "success") {
                $(`#stock-display-${sku}`).text(data.new_total);
                inputField.val("");

                const product = window.dbProducts.find((p) => p.sku === sku);
                if (product) {
                  product.quantity = data.new_total;
                  renderTable();
                }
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
    }

    function renderTable() {
      const tbody = $("#productTableBody");
      tbody.empty();

      const searchTerm = $("#searchInput").val();

      // 2. Get Dropdown Filters
      const filters = {
        aud: $("#filterAudience").val(),
        cat: $("#filterCategory").val(),
        size: $("#filterSize").val(),
        col: $("#filterColor").val(),
        stock: $("#filterStock").val(),
        stat: $("#filterStatus").val(),
      };

      // 3. START FILTERING
      let filtered = window.dbProducts || [];

      filtered = getOmniSearchProducts(filtered, searchTerm);

      // B. Apply Specific Dropdowns (Strict matching)
      filtered = filtered.filter((p) => {
        const stockInfo = getStockStatus(p.quantity);
        return (
          (!filters.aud || p.audience === filters.aud) &&
          (!filters.cat || p.category === filters.cat) &&
          (!filters.col || p.color === filters.col) &&
          (!filters.size || p.size === filters.size) &&
          (!filters.stock || stockInfo.text === filters.stock) &&
          (!filters.stat || (p.status || "Active") === filters.stat)
        );
      });

      const searchNum = parseFloat(searchTerm);
      const isNumericSearch = !isNaN(searchNum) && searchTerm.trim() !== "";

      if (isNumericSearch) {
        filtered.sort((a, b) => parseInt(b.quantity) - parseInt(a.quantity));
      } else {
        filtered.sort((a, b) => b.product_id - a.product_id);
      }

      // 2. Slice
      const startIdx = (currentPage - 1) * rowsPerPage;
      const pageData = filtered.slice(startIdx, startIdx + rowsPerPage);

      // 3. Render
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

      renderPagination(
        currentPage,
        filtered.length,
        rowsPerPage,
        "#paginationContainer"
      );
      if (typeof renderStockAlerts === "function") renderStockAlerts();
    }

    // Table Listeners
    $("#rowsPerPage").change(function () {
      rowsPerPage = parseInt($(this).val());
      currentPage = 1;
      renderTable();
    });

    $("#searchInput").on("keyup input", function () {
      currentPage = 1; // Reset to page 1
      renderTable(); // Re-run the logic above
    });

    $(
      "#filterAudience, #filterCategory, #filterSize, #filterColor, #filterStock, #filterStatus"
    ).on("change input", () => {
      currentPage = 1;
      renderTable();
    });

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

    // Pagination Listeners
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

    $(document).on("click", ".more-btn", function (e) {
      e.stopPropagation();
      $(".action-menu").not($(this).next()).hide();
      $(this).next(".action-menu").toggle();
    });
    $(document).click(() => $(".action-menu").hide());

    renderTable();
  }

  if ($("#productGridContainer").length) {
    initGridSystem();
  } else if ($("#productTableBody").length) {
    initTableSystem();
  }
});

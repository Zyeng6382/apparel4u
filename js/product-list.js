$(document).ready(function () {
  // Guard clause: Only run if the table exists
  if (!$("#productTableBody").length) return;

  let currentPage = 1;
  let rowsPerPage = 10;

  // --- PAGINATION LOGIC ---
  function renderPagination(curr, totalItems, limit) {
    const container = $("#paginationContainer");
    const totalPages = Math.ceil(totalItems / limit);

    // Update "1-10 of 50" text
    const start = totalItems > 0 ? (curr - 1) * limit + 1 : 0;
    const end = Math.min(curr * limit, totalItems);
    $("#totalItems").text(`${start}-${end} of ${totalItems}`);

    container.empty();
    if (totalPages <= 1) return;

    const makeBtn = (text, cls = "", disabled = "") =>
      `<button class="page-btn ${cls}" ${disabled} data-page="${text}">${text}</button>`;

    // Prev Button
    container.append(makeBtn("<", "prev-page", curr === 1 ? "disabled" : ""));

    // Page Numbers logic
    const pagesToShow = [];
    if (totalPages <= 7) {
      for (let i = 1; i <= totalPages; i++) pagesToShow.push(i);
    } else {
      pagesToShow.push(1);
      if (curr > 4) pagesToShow.push("...");
      let s = Math.max(2, curr - 1),
        e = Math.min(totalPages - 1, curr + 1);
      if (curr < 4) {
        s = 2;
        e = 4;
      }
      if (curr > totalPages - 3) {
        s = totalPages - 3;
        e = totalPages - 1;
      }
      for (let i = s; i <= e; i++) pagesToShow.push(i);
      if (curr < totalPages - 3) pagesToShow.push("...");
      pagesToShow.push(totalPages);
    }

    pagesToShow.forEach((p) => {
      if (p === "...") container.append(`<span class="page-dots">•••</span>`);
      else
        container.append(
          makeBtn(p, "page-num " + (p === curr ? "active" : ""))
        );
    });

    // Next Button
    container.append(
      makeBtn(">", "next-page", curr === totalPages ? "disabled" : "")
    );
  }

  // --- INITIALIZATION ---
  // Setup Color Dropdown
  const filterSelect = $("#filterColor");
  filterSelect.html('<option value="">All</option>');
  window.availableColors.sort((a, b) =>
    a.color_name.localeCompare(b.color_name)
  );
  window.availableColors.forEach((c) =>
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

    const minRaw = $("#filterPriceMin").val();
    const maxRaw = $("#filterPriceMax").val();
    const minPrice = minRaw ? parseFloat(minRaw) : 0;
    const maxPrice = maxRaw ? parseFloat(maxRaw) : Infinity;

    // 2. FILTER LOGIC
    const filtered = window.products.filter((p) => {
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

    // 3. RENDER ROWS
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
        let imageUrl = p.image;

        if (p.images && Array.isArray(p.images) && p.images.length > 0) {
          imageUrl = p.images[0];
        }

        const img = imageUrl
          ? `<img src="${imageUrl}" class="product-thumbnail">`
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
               </div>
            </td>
          </tr>
        `);
      });
    }
    renderPagination(currentPage, filtered.length, rowsPerPage);
    renderStockAlerts();
  }

  // --- STOCK ALERT LOGIC ---
  function renderStockAlerts() {
    const alertBox = $(".collapsible-container");
    const content = alertBox.find(".content");
    const btn = alertBox.find(".collapsible");

    const lowStock = window.products.filter(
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
                <button type="button" class="btn-small quick-restock-btn" data-sku="${p.sku}" style="padding:5px 10px; font-size:12px;">Restock</button>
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

    // Toggle
    btn.off("click").click(function () {
      $(this).toggleClass("active");
      content.slideToggle(300);
    });
  }

  // --- LISTENERS ---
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
    renderTable(); // (Check max page in logic if strictness needed)
  });

  $(
    "#filterAudience, #filterCategory, #filterSize, #filterColor, #filterStock, #filterStatus, #filterPriceMin, #filterPriceMax"
  ).on("change input", () => {
    currentPage = 1;
    renderTable();
  });

  $(document).on("click", ".edit-btn", function (e) {
    e.preventDefault();
    window.location.href = `add-product.php?id=${$(this).data("id")}`;
  });

  $(document).on("click", ".more-btn", function (e) {
    e.stopPropagation();
    $(".action-menu").not($(this).next()).hide();
    $(this).next(".action-menu").toggle();
  });
  $(document).click(() => $(".action-menu").hide());

  // Quick Restock Listener
  $(document).on("click", ".quick-restock-btn", function () {
    const sku = $(this).data("sku");
    const inputField = $(`#add-qty-${sku}`);
    const qtyToAdd = parseInt(inputField.val());

    if (!qtyToAdd || qtyToAdd <= 0) {
      alert("Please enter valid quantity.");
      return;
    }

    const btn = $(this);
    btn.prop("disabled", true).text("...");

    fetch("quick-restock.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ sku: sku, qty: qtyToAdd }),
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.status === "success") {
          $(`#stock-display-${sku}`).text(data.new_total);
          inputField.val("");
          const product = window.products.find((p) => p.sku === sku);
          if (product) {
            product.quantity = data.new_total;
            renderTable();
          }
          alert(`Success! Added ${qtyToAdd} units.`);
        } else {
          alert("Error: " + data.message);
        }
      })
      .catch(() => alert("Connection error"))
      .finally(() => btn.prop("disabled", false).text("Restock"));
  });

  // Initial Render
  renderTable();
});

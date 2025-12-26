// ==============================
// DELIVERY LISTING
// ==============================

function initDeliveryListing() {
  let currentPage = 1;
  let rowsPerPage = parseInt($("#rowsPerPage").val()) || 10;

  const table = $(".product-table table");
  const rows = table.find("tbody tr");

  // 1. RENDER TABLE
  function renderTable() {
    rows.hide();

    const startIdx = (currentPage - 1) * rowsPerPage;
    const endIdx = startIdx + rowsPerPage;

    rows.slice(startIdx, endIdx).show();

    if (typeof renderPagination === "function") {
      renderPagination(
        currentPage,
        rows.length,
        rowsPerPage,
        "#paginationContainer"
      );
    }
  }

  // 2. ROWS PER PAGE
  $("#rowsPerPage")
    .off("change.delivery")
    .on("change.delivery", function () {
      rowsPerPage = parseInt($(this).val());
      currentPage = 1;
      renderTable();
    });

  // 3. PAGE BUTTONS
  $(document)
    .off("click.delivery", ".page-btn")
    .on("click.delivery", ".page-btn", function (e) {
      e.preventDefault();
      e.stopImmediatePropagation();

      const btn = $(this);
      if (btn.prop("disabled") || btn.hasClass("disabled")) return;

      const page = btn.data("page");
      const totalPages = Math.ceil(rows.length / rowsPerPage);

      if (page === "<") {
        if (currentPage > 1) currentPage--;
      } else if (page === ">") {
        if (currentPage < totalPages) currentPage++;
      } else {
        currentPage = parseInt(page);
      }

      renderTable();
    });

  renderTable();
}

// 4. INIT
$(document).ready(function () {
  if ($(".product-table").length && $("#paginationContainer").length) {
    initDeliveryListing();
  }
});

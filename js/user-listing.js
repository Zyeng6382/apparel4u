// ==============================
// USER LISTING (MEMBER / ADMIN)
// ==============================

function initUserListing() {
  let currentPage = 1;
  let rowsPerPage = parseInt($("#rowsPerPage").val()) || 10;

  const table = $(".product-table table");
  const rows = table.find("tbody tr");

  // 1. RENDER FUNCTION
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

  // 2. LISTENERS
  $("#rowsPerPage")
    .off("change")
    .on("change", function () {
      rowsPerPage = parseInt($(this).val());
      currentPage = 1;
      renderTable();
    });

  $(document)
    .off("click", ".page-btn")
    .on("click", ".page-btn", function (e) {
      e.preventDefault();
      e.stopImmediatePropagation();

      const btn = $(this);
      if (btn.prop("disabled") || btn.hasClass("disabled")) return;

      const val = btn.data("page");
      const totalPages = Math.ceil(rows.length / rowsPerPage);

      if (val === "<") {
        if (currentPage > 1) currentPage--;
      } else if (val === ">") {
        if (currentPage < totalPages) currentPage++;
      } else {
        currentPage = parseInt(val);
      }
      renderTable();
    });
  renderTable();
}

// 3. INITIALIZATION
$(document).ready(function () {
  if ($(".product-table").length && $("#paginationContainer").length) {
    initUserListing();
  }
});

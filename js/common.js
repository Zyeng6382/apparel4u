// --- GLOBAL DATA HANDLER ---
window.products = window.dbProducts || [];
window.availableColors = window.dbColors || [];

// --- HELPER FUNCTIONS ---
function getStockStatus(qty) {
  qty = parseInt(qty);
  if (qty <= 20) return { text: "Alert", class: "status-alert" };
  if (qty <= 40) return { text: "Attention", class: "status-attention" };
  return { text: "Stocked", class: "status-stocked" };
}

function getProductStatus(status) {
  return status === "Active"
    ? { text: "Active", class: "status-stocked" }
    : { text: "Inactive", class: "status-alert" };
}

/**
 * Returns products that match ANY of these fields.
 */
function getOmniSearchProducts(products, searchTerm) {
  if (!searchTerm) return products;

  const term = searchTerm.toLowerCase().trim();
  const searchNumber = parseFloat(term);
  const isNumericSearch = !isNaN(searchNumber) && term !== "";

  return products.filter((p) => {
    const str = (val) => (val ? String(val).toLowerCase() : "");
    const stockInfo = getStockStatus(p.quantity).text.toLowerCase();
    const statusInfo = getProductStatus(p.status).text.toLowerCase();
    const isNumeric = !isNaN(searchNumber) && term !== "";
    const isYearSearch =
      isNumeric && searchNumber >= 1900 && searchNumber <= 2100;
    const shouldSearchDate = !isNumeric || isYearSearch;

    console.log(
      `Product: ${p.name}, Stock: ${stockInfo}, Status: ${statusInfo}`
    );

    let rawDate = str(p.date_created);
    let readableDate = "";

    if (p.date_created) {
      try {
        const d = new Date(p.date_created);
        readableDate = d
          .toLocaleDateString("en-GB", {
            day: "numeric",
            month: "short",
            year: "numeric",
          })
          .toLowerCase();
      } catch (e) {
        readableDate = "";
      }
    }
    return (
      str(p.name).includes(term) ||
      str(p.sku).includes(term) ||
      str(p.category).includes(term) ||
      str(p.audience).includes(term) ||
      str(p.color).includes(term) ||
      (isNumericSearch && parseInt(p.quantity) <= searchNumber) ||
      (shouldSearchDate &&
        (rawDate.includes(term) || readableDate.includes(term))) ||
      stockInfo.startsWith(term) ||
      statusInfo.startsWith(term)
    );
  });
}

// --- NEW: GLOBAL PAGINATION RENDERER ---
/**
 * @param {number} curr - Current Page Number
 * @param {number} totalItems
 * @param {number} limit
 * @param {string} containerId
 */
function renderPagination(
  curr,
  totalItems,
  limit,
  containerId = "#paginationContainer"
) {
  const container = $(containerId);
  const totalPages = Math.ceil(totalItems / limit);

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
      container.append(makeBtn(p, "page-num " + (p === curr ? "active" : "")));
  });

  // Next Button
  container.append(
    makeBtn(">", "next-page", curr === totalPages ? "disabled" : "")
  );
}

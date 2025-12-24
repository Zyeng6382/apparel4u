// --- GLOBAL DATA HANDLER ---
// Ensure these exist even if the database returns nothing
window.products = window.dbProducts || [];
window.availableColors = window.dbColors || [];

// --- HELPER FUNCTIONS ---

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

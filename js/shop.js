
// ============================================
// 1. GLOBAL FUNCTIONS (Called by HTML)
// ============================================
function reloadWithState(params) {
    const urlParams = new URLSearchParams(window.location.search);

    const sort = urlParams.get('sort') || '';
    const dir = urlParams.get('dir') || '';

    const checkedBoxes = document.querySelectorAll('.item-select:checked');
    let selectedIds = [];
    checkedBoxes.forEach(box => selectedIds.push(box.value));
    const selectedStr = selectedIds.join(',');

    let url = `cart.php?sort=${sort}&dir=${dir}&selected=${selectedStr}`;

    for (const key in params) {
        url += `&${key}=${params[key]}`;
    }

    window.location.href = url;
}

function getSortParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const sort = urlParams.get('sort') || '';
    const dir = urlParams.get('dir') || '';
    return `&sort=${sort}&dir=${dir}`;
}

// // Variant Update
// function updateVariant(oldKey, newColor, newSize) {
//     reloadWithState({
//         mode: 'update_variant',
//         key: oldKey,
//         new_color: newColor,
//         new_size: newSize
//     });
// }


function changeQty(prodId, mode, currentQty = 999) {
    if (mode === 'minus' && currentQty <= 1) {
        if (!confirm("Are you sure you want to remove this item from your cart?")) {
            return;
        }
    }

    reloadWithState({
        update_id: prodId,
        mode: mode
    });
}

// 这一步是为了解决函数名不匹配，并增加抓取 Value 的逻辑
function updateCartVariant(oldKey, uniqueId) {
    // 1. 根据传入的 uniqueId 找到对应的 dropdown
    var colorSelect = document.getElementById('color-' + uniqueId);
    var sizeSelect = document.getElementById('size-' + uniqueId);

    // 2. 获取用户当前选中的值
    var newColor = colorSelect.value;
    var newSize = sizeSelect.value;

    // 3. 构建 URL 参数 (这里替代了 reloadWithState，因为我不确定你那个函数内部逻辑是否完整)
    // 我们直接用原生 JS 操作 URL，最稳妥
    var currentUrl = new URL(window.location.href);

    // 设置 PHP 需要的参数
    currentUrl.searchParams.set('mode', 'update_variant');
    currentUrl.searchParams.set('key', oldKey);
    currentUrl.searchParams.set('new_color', newColor);
    currentUrl.searchParams.set('new_size', newSize);

    // 4. 刷新页面
    window.location.href = currentUrl.toString();
}

// // 你的 Quantity 逻辑似乎没贴出来，但我顺便给你补一个通用的，防止数量更新也有问题
// function changeQty(key, action, currentQty) {
//     // 简单的跳转刷新，假设你后端处理 update_qty 逻辑
//     // 如果你已经有能用的 changeQty，可以忽略这个
//     var newQty = parseInt(currentQty);
//     if (action === 'plus') newQty++;
//     if (action === 'minus' && newQty > 1) newQty--;

//     var currentUrl = new URL(window.location.href);
//     currentUrl.searchParams.set('mode', 'update_qty'); // 确保后端有这个 mode
//     currentUrl.searchParams.set('key', key);
//     currentUrl.searchParams.set('qty', newQty);

//     window.location.href = currentUrl.toString();
// }

// Delete Item in cart
function deleteItem(prodId) {
    if (confirm("Are you sure you want to remove this item?")) {
        reloadWithState({
            update_id: prodId,
            mode: 'delete'
        });
    }
}

// TOGGLE SELECT ALL
function toggleSelectAll(masterCheckbox) {
    const items = document.querySelectorAll('.item-checkbox');

    items.forEach(item => {
        item.checked = masterCheckbox.checked;
    });

    updateTotal();
}

function sortCart(col, dir) {
    const checkedBoxes = document.querySelectorAll('.item-select:checked');
    let selectedIds = [];
    checkedBoxes.forEach(box => selectedIds.push(box.value));
    const selectedStr = selectedIds.join(',');

    window.location.href = `cart.php?sort=${col}&dir=${dir}&selected=${selectedStr}`;
}

function updateDetailQty(change) {
    const input = document.getElementById('qtyInput');
    if (input) {
        let val = parseInt(input.value) || 1;
        val += change;
        if (val < 1) val = 1;
        input.value = val;
    }
}


// UPDATE TOTAL
function updateTotal() {
    const subtotalEl = document.getElementById('display-subtotal');
    if (!subtotalEl) return;

    let subtotal = 0;

    // CHANGE THIS SELECTOR: Use '.item-checkbox' to only find products
    const checkboxes = document.querySelectorAll('.item-checkbox:checked');

    checkboxes.forEach(box => {
        // Safety check: ensure it has a price attribute
        if (box.dataset.price) {
            let val = parseFloat(box.dataset.price);
            if (!isNaN(val)) {
                subtotal += val;
            }
        }
    });

    let shipping = subtotal > 0 ? 10.00 : 0;

    // --- VOUCHER LOGIC ---
    let discount = 0;
    const savedCode = localStorage.getItem('activeVoucherCode');

    if (savedCode && subtotal > 0) {
        if (savedCode === 'SAVE10') discount = 10.00;
        else if (savedCode === 'WELCOME5') discount = subtotal * 0.05;

        // Auto-fill Visuals
        const codeInput = document.getElementById('voucher-code');
        const applyBtn = document.getElementById('apply-btn');
        if (codeInput && applyBtn) {
            if (codeInput.value === '') codeInput.value = savedCode;
            applyBtn.innerText = "Update";
            applyBtn.style.background = "#5e3f44";
        }
    }

    if (discount > subtotal) discount = subtotal;

    const discountInput = document.getElementById('input-discount');
    if (discountInput) discountInput.value = discount.toFixed(2);

    let grandTotal = subtotal + shipping - discount;
    if (grandTotal < 0) grandTotal = 0;

    // Update Text (Force 2 decimal places to avoid format errors)
    document.getElementById('display-shipping').innerText = 'RM ' + shipping.toFixed(2);
    document.getElementById('display-total').innerText = 'RM ' + grandTotal.toFixed(2);
    subtotalEl.innerText = 'RM ' + subtotal.toFixed(2);

    const discountRow = document.getElementById('discount-row');
    const discountDisplay = document.getElementById('display-discount');
    if (discountDisplay && discountRow) {
        discountDisplay.innerText = '- RM ' + discount.toFixed(2);
        discountRow.style.display = (discount > 0) ? 'flex' : 'none';
    }

    // Toggle Checkout Button
    const btn = document.getElementById('checkout-btn');
    if (subtotal === 0) {
        btn.disabled = true;
        btn.style.opacity = '0.6';
        btn.innerText = 'Select Items';
    } else {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.innerText = 'Checkout Selected';
    }
}

// ============================================
// 2. DOM EVENT LISTENERS
// ============================================
document.addEventListener("DOMContentLoaded", function () {

    // Run initial calculation
    updateTotal();

    // --- NEW: STOCK CHECKER LOGIC ---
    const stockDisplay = document.getElementById('stockDisplay');
    const qtyInput = document.getElementById('qtyInput');
    const colorInputs = document.querySelectorAll('input[name="color"]');
    const sizeInputs = document.querySelectorAll('input[name="size"]');
    const addToCartBtn = document.querySelector('.btn-cart');

    function checkStock() {
        const selectedColor = document.querySelector('input[name="color"]:checked');
        const selectedSize = document.querySelector('input[name="size"]:checked');

        if (selectedColor && selectedSize) {
            // Create Key (e.g. "Red_M")
            const key = selectedColor.value + '_' + selectedSize.value;

            if (typeof stockData !== 'undefined' && stockData[key] !== undefined) {
                const limit = parseInt(stockData[key]);

                // Update Text
                if (limit > 0) {
                    stockDisplay.innerText = limit + " pieces available";
                    stockDisplay.style.color = (limit < 10) ? "#e65100" : "#888"; // Orange if low

                    // Enable Buttons
                    if (addToCartBtn) { addToCartBtn.disabled = false; addToCartBtn.style.opacity = "1"; addToCartBtn.innerHTML = '<i class="fa-solid fa-cart-plus"></i> Add To Cart'; }
                    if (buyNowBtn) { buyNowBtn.disabled = false; buyNowBtn.style.opacity = "1"; }

                    // Set Max Limit on Input
                    if (qtyInput) {
                        qtyInput.setAttribute('data-max', limit);
                        if (parseInt(qtyInput.value) > limit) qtyInput.value = limit;
                    }
                } else {
                    // OUT OF STOCK
                    stockDisplay.innerText = "Out of Stock";
                    stockDisplay.style.color = "#dc3545";

                    // Disable Buttons
                    if (addToCartBtn) { addToCartBtn.disabled = true; addToCartBtn.style.opacity = "0.6"; addToCartBtn.innerText = "Out of Stock"; }
                    if (buyNowBtn) { buyNowBtn.disabled = true; buyNowBtn.style.opacity = "0.6"; }

                    if (qtyInput) qtyInput.value = 0;
                }
            }
        } else {
            if (stockDisplay) stockDisplay.innerText = "";
        }
    }

    // Attach Listeners
    if (colorInputs.length > 0) colorInputs.forEach(input => input.addEventListener('change', checkStock));
    if (sizeInputs.length > 0) sizeInputs.forEach(input => input.addEventListener('change', checkStock));

    // OVERRIDE: Update Qty Logic to Check Limit
    window.updateDetailQty = function (change) {
        const input = document.getElementById('qtyInput');
        if (input) {
            let val = parseInt(input.value) || 1;
            const max = parseInt(input.getAttribute('data-max')) || 999;

            // Allow going to 0 only if max is 0 (OOS)
            if (max === 0) return;

            val += change;
            if (val < 1) val = 1;

            if (val > max) {
                val = max;
                alert("Sorry, only " + max + " units available.");
            }
            input.value = val;
        }
    };

    // Voucher Button
    const applyBtn = document.getElementById('apply-btn');
    if (applyBtn) {
        applyBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const codeInput = document.getElementById('voucher-code');
            const code = codeInput.value.trim().toUpperCase();

            if (code === "") {
                localStorage.removeItem('activeVoucherCode');
                document.getElementById('input-discount').value = 0;
                alert("Voucher removed.");
                applyBtn.innerText = "Apply";
                updateTotal();
                return;
            }

            let isValid = false;
            let message = "";

            if (code === 'SAVE10') {
                isValid = true;
                message = "Voucher SAVE10 Applied!";
            } else if (code === 'WELCOME5') {
                isValid = true;
                message = "Voucher WELCOME5 Applied!";
            } else {
                alert("Invalid voucher code.");
                return;
            }

            if (isValid) {
                alert(message);
                localStorage.setItem('activeVoucherCode', code);
                updateTotal();
                applyBtn.innerText = "Update";
            }
        });
    }

    // GALLERY SWAP
    const mainImg = document.getElementById('mainImg');
    const thumbnails = document.querySelectorAll('.thumb');
    if (mainImg && thumbnails.length > 0) {
        thumbnails.forEach(thumb => {
            thumb.addEventListener('click', function () {
                thumbnails.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const newSrc = this.getAttribute('data-src');
                if (newSrc) mainImg.src = newSrc;
            });
        });
    }

    //Validation: Add to Cart 
    const addToCartForm = document.getElementById('addToCartForm');
    if (addToCartForm) {
        addToCartForm.addEventListener('submit', function (e) {
            const color = document.querySelector('input[name="color"]:checked');
            const size = document.querySelector('input[name="size"]:checked');
            if (!color || !size) {
                e.preventDefault();
                alert("Please select both a Color and a Size."); // <--- HERE
            }
        });
    }


    // Validation: Buy Now Button
    const buyNowBtn = document.querySelector('.btn-buy');
    if (buyNowBtn && addToCartForm) {
        buyNowBtn.addEventListener('click', function (e) {
            // 1. Validate Selection
            const color = document.querySelector('input[name="color"]:checked');
            const size = document.querySelector('input[name="size"]:checked');

            if (!color || !size) {
                alert("Please select both a Color and a Size.");
                return;
            }

            // 2. Change Action to 'buy_now'
            const actionInput = addToCartForm.querySelector('input[name="action"]');
            if (actionInput) {
                actionInput.value = 'buy_now';
            }

            // 3. Submit Form
            addToCartForm.submit();
        });
    }

    //Success Added to Cart
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'success') {
        alert("Added to cart successfully!");
        // Optional: Clean URL
        const newUrl = window.location.pathname + "?id=" + urlParams.get('id');
        window.history.replaceState({}, document.title, newUrl);
    }

    //Payment Gateway Validation
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function (e) {
            const pinInput = document.getElementById('tng-pin');
            if (pinInput) {
                const pin = pinInput.value.trim();
                const pinRegex = /^\d{6}$/;

                if (!pinRegex.test(pin)) {
                    e.preventDefault();
                    alert("Please enter a valid 6-digit PIN.");
                    return;
                }
            }

            const payBtn = document.getElementById('payBtn');
            if (payBtn) {
                payBtn.innerText = "Processing...";
                payBtn.style.opacity = "0.7";
                payBtn.style.cursor = "not-allowed";
            }
        });
    }

    // ============================================
    // H. PDF RECEIPT GENERATION
    // ============================================
    // const downloadPdfBtn = document.getElementById('downloadPdfBtn');

    // if (downloadPdfBtn) {
    //     downloadPdfBtn.addEventListener('click', function () {
    //         const element = document.getElementById('receipt-content');

    //         const filename = this.getAttribute('data-filename') || 'Receipt.pdf';

    //         // Set PDF options
    //         const opt = {
    //             margin: 0.5,
    //             filename: filename,
    //             image: { type: 'jpeg', quality: 0.98 },
    //             html2canvas: { scale: 2 },
    //             jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    //         };

    //         // Generate
    //         if (typeof html2pdf !== 'undefined') {
    //             html2pdf().set(opt).from(element).save();
    //         } else {
    //             alert("Error: PDF Library not loaded.");
    //         }
    //     });
    // }


    // ============================================
    // J. CHECKOUT ADDRESS & INFO SELECTION
    // ============================================

    function updateAddressField() {

        const selectedRadio = document.querySelector('input[name="addr_selector"]:checked');
        const textArea = document.getElementById('finalAddress');

        // Inputs for Personal Info
        const nameInput = document.getElementById('input-name');
        const phoneInput = document.getElementById('input-phone');
        const emailInput = document.getElementById('input-email');

        if (selectedRadio) {
            if (selectedRadio.value === 'new') {
                // --- MODE: NEW ADDRESS ---
                if (textArea) {
                    textArea.value = "";
                    textArea.readOnly = false;
                    textArea.style.backgroundColor = "#fff";
                    textArea.style.color = "#333";
                    textArea.placeholder = "Please enter your new delivery address here...";
                    textArea.focus();
                }

                if (nameInput) { nameInput.value = ""; nameInput.readOnly = false; nameInput.style.backgroundColor = "#fff"; }
                if (phoneInput) { phoneInput.value = ""; phoneInput.readOnly = false; phoneInput.style.backgroundColor = "#fff"; }
                if (emailInput) { emailInput.value = ""; emailInput.readOnly = false; emailInput.style.backgroundColor = "#fff"; }

            } else {
                // --- MODE: SAVED ADDRESS ---
                if (textArea) {
                    textArea.value = selectedRadio.value;
                    textArea.readOnly = true;
                    textArea.style.backgroundColor = "#f9f9f9"; // Read-only look
                    textArea.style.color = "#555";
                }

                if (typeof currentUser !== 'undefined') {
                    if (nameInput) { nameInput.value = currentUser.name; nameInput.readOnly = true; nameInput.style.backgroundColor = "#f9f9f9"; }
                    if (phoneInput) { phoneInput.value = currentUser.phone; phoneInput.readOnly = true; phoneInput.style.backgroundColor = "#f9f9f9"; }
                    if (emailInput) { emailInput.value = currentUser.email; emailInput.readOnly = true; emailInput.style.backgroundColor = "#f9f9f9"; }
                }
            }
        }
    }

    // Attach Listeners
    const addrRadios = document.querySelectorAll('.addr-radio');
    if (addrRadios.length > 0) {
        addrRadios.forEach(radio => {
            radio.addEventListener('change', updateAddressField);
        });

        updateAddressField();
    }
});

// ============================================
// 3. PROFILE PAGE LOGIC
// ============================================
function scrollToSection(id) {
    const element = document.getElementById(id);
    if (element) {
        const yOffset = -20;
        const y = element.getBoundingClientRect().top + window.pageYOffset + yOffset;

        window.scrollTo({ top: y, behavior: 'smooth' });
    }
}

window.scrollToSection = scrollToSection;

// ============================================
// 4. VISUAL SEARCH LOGIC (NEW)
// ============================================

document.addEventListener("DOMContentLoaded", function () {

    // 1. Elements
    const modal = document.getElementById("visualSearchModal");
    const btn = document.getElementById("openVisualSearch"); // The Camera Icon
    const closeSpan = document.getElementsByClassName("vs-close")[0];
    const dropZone = document.getElementById("vsDropZone");
    const fileInput = document.getElementById("vsFileInput");
    const scanAnim = document.getElementById("vsScanning");
    const initialContent = document.getElementById("vsInitialContent");

    // 2. Open/Close Logic
    if (btn && modal) {
        btn.onclick = function () {
            modal.style.display = "block";
        }
    }

    if (closeSpan) {
        closeSpan.onclick = function () {
            resetModal();
            modal.style.display = "none";
        }
    }

    window.onclick = function (event) {
        if (event.target == modal) {
            resetModal();
            modal.style.display = "none";
        }
    }

    function resetModal() {
        const initialContent = document.getElementById("vsInitialContent");
        const scanAnim = document.getElementById("vsScanning");
        const fileInput = document.getElementById("vsFileInput");

        // Reset to original state
        if (scanAnim) scanAnim.style.display = 'none';
        if (initialContent) initialContent.style.display = 'block';
        if (fileInput) fileInput.value = '';
    }

    // 3. Drag & Drop Visuals
    if (dropZone) {
        dropZone.addEventListener('click', () => fileInput.click());

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleImageUpload(files[0]);
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                handleImageUpload(fileInput.files[0]);
            }
        });
    }

    // 4. Handle Upload & "Scan"
    function handleImageUpload(file) {

        setTimeout(() => {
            // 1. Check if the path is actually correct. Relative paths like ../../ are often the cause of 404s.
            // Try using an absolute path temporarily to test, e.g., '/page/member/search_image_handler.php'
            fetch('../../page/member/search_image_handler.php', {
                method: 'POST',
                body: formData
            })
                .then(async response => {
                    // 2. Check if the server actually responded with OK (200)
                    if (!response.ok) {
                        throw new Error(`Server Error: ${response.status} ${response.statusText}`);
                    }

                    // 3. get the text first to check if it's valid JSON
                    const text = await response.text();
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error("Server returned non-JSON response:", text);
                        throw new Error("Invalid JSON response from server");
                    }
                })
                .then(data => {
                    if (data.status === 'success') {
                        // CHANGED: We now expect 'ids' (e.g., "10,15,20") instead of 'keyword'
                        // This matches your PHP condition: if (isset($_GET['img_search'])...)
                        window.location.href = 'dashboard.php?img_search=' + encodeURIComponent(data.ids);
                    } else {
                        alert("Search failed: " + (data.message || "Unknown error"));
                        resetModal();
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert("An error occurred: " + error.message);
                    resetModal();
                });
        }, 1500);
    }
});

// ============================================
// 5. WISHLIST LOGIC
// ============================================
window.toggleWishlistVisibility = function (btn) {
    const hiddenItems = document.querySelectorAll('.extra-wishlist-item');
    const isExpanded = btn.getAttribute('data-expanded') === 'true';

    if (isExpanded) {
        hiddenItems.forEach(item => item.style.display = 'none');
        btn.innerText = "See All Wishlist";
        btn.setAttribute('data-expanded', 'false');
        document.getElementById('wishlist').scrollIntoView({ behavior: 'smooth' });
    } else {
        hiddenItems.forEach(item => {
            item.style.display = '';
            item.style.opacity = '0';
            setTimeout(() => item.style.opacity = '1', 50);
        });
        btn.innerText = "Show Less";
        btn.setAttribute('data-expanded', 'true');
    }
};

window.toggleWishlist = function (e, productId, btnElement, handlerPath) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // 2. Immediate Visual Update
    const icon = btnElement.querySelector('i');
    const isActive = btnElement.classList.contains('active');

    if (isActive) {
        btnElement.classList.remove('active');
        icon.classList.remove('fa-solid');
        icon.classList.add('fa-regular');
        icon.style.color = '#ccc';
    } else {
        btnElement.classList.add('active');
        icon.classList.remove('fa-regular');
        icon.classList.add('fa-solid');
        icon.style.color = '#dc3545';
    }

    // 3. Send to Backend
    const formData = new FormData();
    formData.append('product_id', productId);

    const finalPath = handlerPath || '../cart/wishlist_handler.php';

    fetch(finalPath, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .catch(error => console.error('Wishlist Error:', error));

    return false;
};

window.showAllWishlist = function () {
    // 1. Find all hidden items
    const hiddenItems = document.querySelectorAll('.extra-wishlist-item');

    // 2. Reveal them
    hiddenItems.forEach(item => {
        item.style.display = '';
        item.style.opacity = '0';
        setTimeout(() => item.style.opacity = '1', 50);
    });

    // 3. Hide the "See All" button
    const btn = document.getElementById('seeAllWishlistBtn');
    if (btn) btn.style.display = 'none';
};
function openModal() {
    document.getElementById('editModal').style.display = 'flex';
}

// Close the modal
function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal if user clicks outside the box
window.onclick = function (event) {
    var modal = document.getElementById('editModal');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}

function toggleEdit(enable) {
    const form = document.getElementById('profileForm');
    const editBtn = document.getElementById('editBtn');
    const editActions = document.getElementById('editActions');

    if (enable) {
        // Enable Edit Mode
        form.classList.add('is-editing');
        editBtn.style.display = 'none';
        editActions.style.display = 'flex';
    } else {
        // Cancel Edit Mode
        form.classList.remove('is-editing');
        editBtn.style.display = 'inline-flex';
        editActions.style.display = 'none';
    }
}

// function toggleEdit(enable) {
//         // Get the containers
//         var grid = document.getElementById('personalInfoGrid');
//         var header = document.getElementById('headerActions');
//         var editClass = document.getElementsByClassName('edit-input');

//         if (enable) {
//             // Activate Editing: Add classes
//             grid.classList.add('is-editing');
//             header.classList.add('is-editing-actions');

//             editClass.type("text");

//         } else {
//             // Cancel Editing: Remove classes
//             grid.classList.remove('is-editing');
//             header.classList.remove('is-editing-actions');

//             // Optional: Reset form data to original if cancelled
//             document.getElementById('profileForm').reset();
//         }
//     }

function toggleEdit(enable) {
    const form = document.getElementById('profileForm');
    const editBtn = document.getElementById('editBtn');
    const editActions = document.getElementById('editActions');

    const emailView = document.getElementById('emailViewMode');
    const emailEdit = document.getElementById('emailEditMode');
    const otpContainer = document.getElementById('otpContainer');
    const emailInput = document.getElementById('emailInput');
    const sendOtpBtn = document.getElementById('sendOtpBtn'); // 获取 Verify 按钮

    const phoneView = document.getElementById('phoneViewMode');
    const phoneEdit = document.getElementById('phoneEditMode');
    const phoneInput = document.getElementById('phoneInput');

    if (enable) {
        if (form) form.classList.add('is-editing');
        editBtn.style.display = 'none';
        editActions.style.display = 'flex';

        emailView.style.display = 'none';
        emailEdit.style.display = 'flex';
        if (sendOtpBtn) sendOtpBtn.style.display = 'none';

        if (phoneView) phoneView.style.display = 'none';
        if (phoneEdit) phoneEdit.style.display = 'block';

    } else {
        if (form) form.classList.remove('is-editing');
        editBtn.style.display = 'inline-flex';
        editActions.style.display = 'none';

        emailView.style.display = 'block';
        emailEdit.style.display = 'none';
        otpContainer.style.display = 'none';

        // [新增] 点击 Cancel 时，把输入框的值重置回原始邮箱
        if (emailInput) {
            emailInput.value = emailInput.getAttribute('data-original');
            emailInput.readOnly = false; // 解锁
        }

        // Phone 复原 (新增!)
        if (phoneView) phoneView.style.display = 'block';
        if (phoneEdit) phoneEdit.style.display = 'flex';

        // Phone 重置回原始值 (新增!)
        if (phoneInput) {
            phoneInput.value = phoneInput.getAttribute('data-original');
            phoneInput.readOnly = false;
        }
    }
}

function cancelEdit() {
    // 1. Hide Email Elements
    document.getElementById('otpContainer').style.display = 'none';
    document.getElementById('sendOtpBtn').style.display = 'none';
    document.getElementById('otpInput').value = ''; // Optional: clear input

    // 2. Hide Phone Elements (ADD THESE LINES)
    document.getElementById('phoneOtpContainer').style.display = 'none';
    document.getElementById('sendPhoneOtpBtn').style.display = 'none';
    document.getElementById('phoneOtpInput').value = ''; // Clear the phone input
    document.getElementById('phoneOtpMessage').innerText = ''; // Clear any success/error messages
}

document.addEventListener('DOMContentLoaded', function () {
    // --- 1. 获取元素 ---
    const sendOtpBtn = document.getElementById('sendOtpBtn');
    const verifyOtpBtn = document.getElementById('verifyOtpBtn');
    const emailInput = document.getElementById('emailInput');
    const otpContainer = document.getElementById('otpContainer');
    const otpInput = document.getElementById('otpInput');
    const otpMessage = document.getElementById('otpMessage');
    const isVerifiedField = document.getElementById('isEmailVerified');

    // Phone 元素
    const phoneInput = document.getElementById('phoneInput');
    const sendPhoneOtpBtn = document.getElementById('sendPhoneOtpBtn');
    const verifyPhoneOtpBtn = document.getElementById('verifyPhoneOtpBtn'); 
    const phoneOtpInput = document.getElementById('phoneOtpInput');
    const phoneOtpContainer = document.getElementById('phoneOtpContainer'); // 确保你有这个ID
    const phoneMessage = document.getElementById('phoneOtpMessage'); // 确保你有这个ID
    const isPhoneVerifiedField = document.getElementById('isPhoneVerified');

    // ==========================================
    //               EMAIL 逻辑
    // ==========================================

    // 1. 监听 Email 输入变化
    if (emailInput) {
        emailInput.addEventListener('input', function () {
            const originalEmail = this.getAttribute('data-original');
            const currentEmail = this.value;

            if (currentEmail !== originalEmail && currentEmail.trim() !== "") {
                sendOtpBtn.style.display = 'inline-block';
                isVerifiedField.value = 'false';
            } else {
                sendOtpBtn.style.display = 'none';
                otpContainer.style.display = 'none';
            }
        });
    }

    // 2. 点击 Email Verify (发送验证码)
    if (sendOtpBtn) {
        sendOtpBtn.addEventListener('click', function () {
            if (!emailInput.value) { alert("Please enter email"); return; }

            sendOtpBtn.disabled = true;
            sendOtpBtn.innerText = "Sending...";

            fetch('send_otp_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                // ✅ 正确：带上了 type=email
                body: 'type=email&target=' + encodeURIComponent(emailInput.value)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    otpContainer.style.display = 'block';
                    alert('Code sent!');
                } else {
                    alert(data.message);
                }
                sendOtpBtn.disabled = false;
                sendOtpBtn.innerText = "Verify";
            });
        });
    }

    // 3. 点击 Email Confirm (提交验证码)
    if (verifyOtpBtn) {
        verifyOtpBtn.addEventListener('click', function () {
            const code = otpInput.value;
            fetch('verify_otp_code.php', { // 确保文件名正确
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                // 🛑【你之前的错误在这里】：必须加上 type=email
                body: 'type=email&otp=' + encodeURIComponent(code) 
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    otpMessage.style.color = 'green';
                    otpMessage.innerText = 'Verified!';
                    isVerifiedField.value = 'true';
                    emailInput.readOnly = true;
                    sendOtpBtn.style.display = 'none';
                    otpContainer.style.display = 'none';
                } else {
                    otpMessage.style.color = 'red';
                    otpMessage.innerText = 'Invalid Code';
                }
            });
        });
    }

    // ==========================================
    //               PHONE 逻辑
    // ==========================================

    // 4. 监听 Phone 输入变化
    if (phoneInput) {
        phoneInput.addEventListener('input', function () {
            const originalPhone = this.getAttribute('data-original');
            const currentPhone = this.value;

            if (currentPhone !== originalPhone && currentPhone.trim() !== "") {
                sendPhoneOtpBtn.style.display = 'inline-block';
                if(isPhoneVerifiedField) isPhoneVerifiedField.value = 'false';
            } else {
                sendPhoneOtpBtn.style.display = 'none';
                if(phoneOtpContainer) phoneOtpContainer.style.display = 'none';
            }
        });
    }

    // 5. 点击 Phone Verify (发送验证码)
    if (sendPhoneOtpBtn) {
        sendPhoneOtpBtn.addEventListener('click', function () {
            if (!phoneInput.value) { alert("Please enter phone number"); return; }
            
            sendPhoneOtpBtn.disabled = true;
            sendPhoneOtpBtn.innerText = "Sending...";

            fetch('send_otp_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                // ✅ 正确：这里是 type=phone
                body: 'type=phone&target=' + encodeURIComponent(phoneInput.value)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if(phoneOtpContainer) phoneOtpContainer.style.display = 'block';
                    alert('SMS Code sent (check otp_log.txt)');
                } else {
                    alert(data.message);
                }
                sendPhoneOtpBtn.disabled = false;
                sendPhoneOtpBtn.innerText = "Verify";
            });
        });
    }

    // 6. 点击 Phone Confirm (提交验证码)
    if (verifyPhoneOtpBtn) {
        verifyPhoneOtpBtn.addEventListener('click', function () {
            const code = phoneOtpInput.value;
            fetch('verify_otp_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                // ✅ 正确：这里是 type=phone
                body: 'type=phone&otp=' + encodeURIComponent(code)
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if(phoneMessage) {
                        phoneMessage.style.color = 'green';
                        phoneMessage.innerText = 'Verified!';
                    }
                    if(isPhoneVerifiedField) isPhoneVerifiedField.value = 'true';
                    
                    phoneInput.readOnly = true;
                    sendPhoneOtpBtn.style.display = 'none';
                    if(phoneOtpContainer) phoneOtpContainer.style.display = 'none';
                } else {
                    if(phoneMessage) {
                        phoneMessage.style.color = 'red';
                        phoneMessage.innerText = 'Invalid Code';
                    }
                }
            });
        });
    }
});

//Add new address
function openAddressModal(data = null) {
    const modal = document.getElementById('addressModal');
    const title = document.getElementById('modalTitle');
    
    // Inputs
    const idInput = document.getElementById('addr_id');
    const typeInput = document.getElementById('addr_type');
    const houseInput = document.getElementById('addr_house');
    const streetInput = document.getElementById('addr_street');
    const cityInput = document.getElementById('addr_city');
    const zipInput = document.getElementById('addr_zip');
    const stateInput = document.getElementById('addr_state');

    if (data) {
        title.innerText = "Edit Address";
        idInput.value = data.id;
        typeInput.value = data.type;
        houseInput.value = data.house;
        streetInput.value = data.street;
        cityInput.value = data.city;
        zipInput.value = data.zip;
        stateInput.value = data.state;
    } else {
        title.innerText = "Add New Address";
        idInput.value = "";
        typeInput.value = "";
        houseInput.value = "";
        streetInput.value = "";
        cityInput.value = "";
        zipInput.value = "";
        stateInput.value = "";
    }
    modal.style.display = 'flex';
}

async function handleAddressSubmit(event) {
    event.preventDefault(); 
    const saveBtn = event.submitter;

    const addressData = {
        id: document.getElementById('addr_id').value, 
        type: document.getElementById('addr_type').value,
        house: document.getElementById('addr_house').value,
        street: document.getElementById('addr_street').value,
        city: document.getElementById('addr_city').value,
        zip: document.getElementById('addr_zip').value,
        state: document.getElementById('addr_state').value
    };

    try {
        const response = await fetch('save-address.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(addressData)
        });
        const result = await response.json();

        if (result.status === 'success') {
            alert("Success!");
            location.reload(); 
        } else {
            alert("Error: " + result.message);
        }
    } catch (e) {
        alert("System error occurs.");
    }
}

function closeAddressModal() {
    document.getElementById('addressModal').style.display = 'none';
}

function appendNewAddress(data) {
    const container = document.getElementById('addressContainer');
    const emptyMsg = document.getElementById('noAddressMsg');

    if (emptyMsg) emptyMsg.style.display = 'none';

    const newCardHTML = `
        <div class="address-card" style="position: relative; padding-bottom: 40px;">
            <div class="addr-header">
                <strong style="color:#5e3f44;">${data.type}</strong>
                <i class="fa-solid fa-map-pin" style="color:#ccc;"></i>
            </div>
            <p style="margin: 0; color: #555; font-size: 14px; line-height: 1.6;">
                ${data.house}, ${data.street}<br>
                ${data.zip} ${data.city}<br>
                ${data.state}
            </p>
            <div class="card-actions" style="position: absolute; bottom: 10px; right: 10px; display: flex; gap: 5px;">
                <button type="button" class="btn-icon">
                    <i class="fa fa-pencil" style="color: #666;"></i>
                </button>
                <form method="POST" onsubmit="return confirm('Delete this address?');" style="display:inline;">
                    <input type="hidden" name="delete_address_id" value="${data.id}">
                    <button type="submit" name="delete_address" class="btn-icon">
                        <i class="fa fa-trash" style="color: #d9534f;"></i>
                    </button>
                </form>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', newCardHTML);
}

// --- USAGE EXAMPLE ---
// When your modal "Save" button is clicked, do this:

function onSaveAddress() {
    // A. Gather data from inputs
    const addressData = {
        type: document.getElementById('inputType').value, // e.g., "Home"
        house: document.getElementById('inputHouse').value,
        street: document.getElementById('inputStreet').value,
        city: document.getElementById('inputCity').value,
        zip: document.getElementById('inputZip').value,
        state: document.getElementById('inputState').value
    };

    // B. Update the UI immediately
    appendNewAddress(addressData);

    // C. Close modal / Clear form
}

// Close modal if user clicks outside the box
window.onclick = function(event) {
    const modal = document.getElementById('addressModal');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}

// function onSaveButtonClick() {
//     // A. Collect values from your input fields
//     // (Assuming your inputs have these IDs)
//     const newAddressData = {
//         type:   document.getElementById('inputType').value,
//         house:  document.getElementById('inputHouse').value,
//         street: document.getElementById('inputStreet').value,
//         city:   document.getElementById('inputCity').value,
//         zip:    document.getElementById('inputZip').value,
//         state:  document.getElementById('inputState').value
//     };

//     // B. Call the function we created in Step 2
//     appendNewAddress(newAddressData);

//     // C. Close the modal
//     // closeAddressModal(); 
// }
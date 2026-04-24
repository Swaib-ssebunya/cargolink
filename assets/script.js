// assets/script.js - Complete frontend JavaScript

// =====================================================
// HELPER FUNCTIONS
// =====================================================

// API call function
async function apiCall(endpoint, data, method = 'POST') {
    try {
        const response = await fetch(endpoint, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, error: 'Network error. Please try again.' };
    }
}

// Show alert message
function showAlert(elementId, message, type = 'success') {
    const el = document.getElementById(elementId);
    if (el) {
        el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => {
            if (el.innerHTML === `<div class="alert alert-${type}">${message}</div>`) {
                el.innerHTML = '';
            }
        }, 5000);
    }
}

// Show loading state
function showLoading(elementId) {
    const el = document.getElementById(elementId);
    if (el) {
        el.innerHTML = '<div class="spinner"></div> Loading...';
    }
}

// Get URL parameters
function getUrlParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
}

// Store user session in localStorage
function setUserSession(user) {
    localStorage.setItem('user', JSON.stringify(user));
}

function getUserSession() {
    const user = localStorage.getItem('user');
    return user ? JSON.parse(user) : null;
}

function clearUserSession() {
    localStorage.removeItem('user');
}

// Check if user is logged in
function isLoggedIn() {
    return getUserSession() !== null;
}

// Redirect if not logged in
function requireAuth() {
    if (!isLoggedIn()) {
        window.location.href = 'login.html';
        return false;
    }
    return true;
}

// Redirect based on user type
function redirectToDashboard() {
    const user = getUserSession();
    if (user) {
        window.location.href = 'dashboard.html';
    } else {
        window.location.href = 'login.html';
    }
}

// =====================================================
// AUTHENTICATION FUNCTIONS
// =====================================================

// Login function
async function login(event) {
    if (event) event.preventDefault();
    
    const phone = document.getElementById('phone')?.value;
    const userType = document.getElementById('user_type')?.value;
    
    if (!phone || !userType) {
        showAlert('loginResult', 'Please enter phone and select user type', 'error');
        return;
    }
    
    showLoading('loginResult');
    
    const result = await apiCall('api/login.php', { phone: phone, user_type: userType });
    
    if (result.success) {
        setUserSession(result.user);
        showAlert('loginResult', 'Login successful! Redirecting...', 'success');
        setTimeout(() => {
            window.location.href = 'dashboard.html';
        }, 1500);
    } else {
        showAlert('loginResult', result.error, 'error');
    }
}

// Register function
async function register(event) {
    if (event) event.preventDefault();
    
    const formData = {
        phone: document.getElementById('phone')?.value,
        name: document.getElementById('name')?.value,
        email: document.getElementById('email')?.value,
        user_type: document.getElementById('user_type')?.value,
        company_name: document.getElementById('company_name')?.value,
        location: document.getElementById('location')?.value
    };
    
    if (!formData.phone || !formData.name) {
        showAlert('registerResult', 'Please fill all required fields', 'error');
        return;
    }
    
    showLoading('registerResult');
    
    const result = await apiCall('api/register.php', formData);
    
    if (result.success) {
        showAlert('registerResult', 'Registration successful! Please login.', 'success');
        setTimeout(() => {
            window.location.href = 'login.html';
        }, 2000);
    } else {
        showAlert('registerResult', result.error, 'error');
    }
}

// Logout
function logout() {
    clearUserSession();
    window.location.href = 'index.html';
}

// =====================================================
// DASHBOARD FUNCTIONS
// =====================================================

// Load dashboard data
async function loadDashboard() {
    const user = getUserSession();
    if (!user) return;
    
    // Display user info
    const userNameEl = document.getElementById('userName');
    const userTypeEl = document.getElementById('userType');
    if (userNameEl) userNameEl.textContent = user.name;
    if (userTypeEl) userTypeEl.textContent = user.user_type === 'customer' ? 'Customer' : 'Asset Owner';
    
    // Load stats
    await loadStats();
    
    // Load user-specific data
    if (user.user_type === 'customer') {
        await loadMyCargo();
        await loadMyTrips();
    } else if (user.user_type === 'asset_owner') {
        await loadMyAssets();
        await loadMyBids();
        await loadMyTrips();
        await loadAvailableCargo();
    }
}

// Load statistics
async function loadStats() {
    const user = getUserSession();
    if (!user) return;
    
    const result = await apiCall('api/get_stats.php', { user_id: user.id }, 'POST');
    
    if (result.success) {
        const stats = result.stats;
        const statElements = ['totalTrips', 'totalEarnings', 'activeTrips', 'rating'];
        statElements.forEach(stat => {
            const el = document.getElementById(stat);
            if (el && stats[stat] !== undefined) {
                if (stat === 'totalEarnings') {
                    el.textContent = 'UGX ' + (stats[stat] || 0).toLocaleString();
                } else {
                    el.textContent = stats[stat] || 0;
                }
            }
        });
    }
}

// Load my cargo postings (for customers)
async function loadMyCargo() {
    const user = getUserSession();
    if (!user) return;
    
    const container = document.getElementById('myCargoList');
    if (!container) return;
    
    showLoading('myCargoList');
    
    const result = await apiCall('api/get_cargo.php', { user_id: user.id }, 'POST');
    
    if (result.success && result.cargo.length > 0) {
        let html = '<div class="table-container"><table><thead><tr><th>ID</th><th>From → To</th><th>Weight</th><th>Budget</th><th>Status</th><th>Action</th></tr></thead><tbody>';
        result.cargo.forEach(cargo => {
            html += `<tr>
                <td>${cargo.id.substring(0, 8)}...</td>
                <td>${cargo.pickup_city} → ${cargo.dropoff_city}</td>
                <td>${cargo.weight_kg} kg</td>
                <td>UGX ${(cargo.budget || 0).toLocaleString()}</td>
                <td><span class="badge badge-${cargo.status}">${cargo.status}</span></td>
                <td><button class="btn btn-primary btn-sm" onclick="viewBids('${cargo.id}')">View Bids</button></td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No cargo postings yet. <a href="post_cargo.html">Post your first cargo</a></div>';
    }
}

// Load my assets (for asset owners)
async function loadMyAssets() {
    const user = getUserSession();
    if (!user) return;
    
    const container = document.getElementById('myAssetsList');
    if (!container) return;
    
    showLoading('myAssetsList');
    
    const result = await apiCall('api/get_assets.php', { owner_id: user.id }, 'POST');
    
    if (result.success && result.assets.length > 0) {
        let html = '<div class="table-container"><table><thead><tr><th>Type</th><th>Registration</th><th>Capacity</th><th>Location</th><th>Status</th><th>Action</th></tr></thead><tbody>';
        result.assets.forEach(asset => {
            html += `<tr>
                <td>${asset.asset_type}</td>
                <td>${asset.registration}</td>
                <td>${asset.capacity_kg} kg</td>
                <td>${asset.current_city}</td>
                <td><span class="badge badge-${asset.status}">${asset.status}</span></td>
                <td><a href="update_location.html?asset_id=${asset.id}" class="btn btn-sm btn-outline">Update Location</a></td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No assets registered. <a href="register_asset.html">Register your first asset</a></div>';
    }
}

// Load my bids (for asset owners)
async function loadMyBids() {
    const user = getUserSession();
    if (!user) return;
    
    const container = document.getElementById('myBidsList');
    if (!container) return;
    
    const result = await apiCall('api/get_bids.php', { owner_id: user.id }, 'POST');
    
    if (result.success && result.bids.length > 0) {
        let html = '<div class="table-container"><table><thead><tr><th>Cargo</th><th>From → To</th><th>Bid Amount</th><th>Status</th></tr></thead><tbody>';
        result.bids.forEach(bid => {
            html += `<tr>
                <td>${bid.cargo_description}</td>
                <td>${bid.pickup_city} → ${bid.dropoff_city}</td>
                <td>UGX ${(bid.amount || 0).toLocaleString()}</td>
                <td><span class="badge badge-${bid.status}">${bid.status}</span></td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No bids placed yet.</div>';
    }
}

// Load my trips
async function loadMyTrips() {
    const user = getUserSession();
    if (!user) return;
    
    const container = document.getElementById('myTripsList');
    if (!container) return;
    
    const result = await apiCall('api/get_trips.php', { user_id: user.id }, 'POST');
    
    if (result.success && result.trips.length > 0) {
        let html = '<div class="table-container"><table><thead><tr><th>Cargo</th><th>Amount</th><th>Status</th><th>Release Code</th><th>Action</th></tr></thead><tbody>';
        result.trips.forEach(trip => {
            html += `<tr>
                <td>${trip.cargo_description || 'N/A'}</td>
                <td>UGX ${(trip.agreed_amount || 0).toLocaleString()}</td>
                <td><span class="badge badge-${trip.status}">${trip.status}</span></td>
                <td>${trip.release_code || '—'}</td>
                <td><a href="trip_details.html?trip_id=${trip.id}" class="btn btn-sm btn-primary">View Details</a></td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No active or past trips.</div>';
    }
}

// Load available cargo (for asset owners to bid)
async function loadAvailableCargo() {
    const user = getUserSession();
    if (!user) return;
    
    const container = document.getElementById('availableCargoList');
    if (!container) return;
    
    showLoading('availableCargoList');
    
    const result = await apiCall('api/get_cargo.php', { status: 'open' }, 'POST');
    
    if (result.success && result.cargo.length > 0) {
        let html = '<div class="grid-2">';
        result.cargo.forEach(cargo => {
            html += `
                <div class="card">
                    <h4>📦 ${cargo.cargo_type || 'Cargo'}</h4>
                    <p><strong>📍 From:</strong> ${cargo.pickup_location}</p>
                    <p><strong>🎯 To:</strong> ${cargo.dropoff_location}</p>
                    <p><strong>⚖️ Weight:</strong> ${cargo.weight_kg} kg</p>
                    <p><strong>💰 Budget:</strong> UGX ${(cargo.budget || 0).toLocaleString()}</p>
                    <p><strong>📅 Deadline:</strong> ${cargo.pickup_deadline}</p>
                    <button class="btn btn-primary" onclick="placeBid('${cargo.id}')">Place Bid</button>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No available cargo at the moment.</div>';
    }
}

// =====================================================
// CARGO & BID FUNCTIONS
// =====================================================

// Post cargo
async function postCargo(event) {
    if (event) event.preventDefault();
    
    const user = getUserSession();
    if (!user || user.user_type !== 'customer') {
        showAlert('postCargoResult', 'Only customers can post cargo', 'error');
        return;
    }
    
    const formData = {
        customer_id: user.id,
        cargo_type: document.getElementById('cargo_type')?.value,
        description: document.getElementById('description')?.value,
        weight_kg: document.getElementById('weight_kg')?.value,
        dimensions: document.getElementById('dimensions')?.value,
        pickup_location: document.getElementById('pickup_location')?.value,
        pickup_city: document.getElementById('pickup_city')?.value,
        dropoff_location: document.getElementById('dropoff_location')?.value,
        dropoff_city: document.getElementById('dropoff_city')?.value,
        pickup_deadline: document.getElementById('pickup_deadline')?.value,
        preferred_asset_type: document.getElementById('preferred_asset_type')?.value,
        budget: document.getElementById('budget')?.value
    };
    
    showLoading('postCargoResult');
    
    const result = await apiCall('api/post_cargo.php', formData);
    
    if (result.success) {
        showAlert('postCargoResult', 'Cargo posted successfully! Asset owners can now bid.', 'success');
        setTimeout(() => {
            window.location.href = 'dashboard.html';
        }, 2000);
    } else {
        showAlert('postCargoResult', result.error, 'error');
    }
}

// Place bid on cargo
async function placeBid(cargoId) {
    const user = getUserSession();
    if (!user || user.user_type !== 'asset_owner') {
        alert('Only asset owners can place bids');
        window.location.href = 'login.html';
        return;
    }
    
    const amount = prompt('Enter your bid amount (UGX):');
    if (!amount || isNaN(amount)) return;
    
    const result = await apiCall('api/place_bid.php', {
        cargo_id: cargoId,
        asset_owner_id: user.id,
        amount: parseInt(amount)
    });
    
    if (result.success) {
        alert('Bid placed successfully!');
        location.reload();
    } else {
        alert('Error: ' + result.error);
    }
}

// View bids for a cargo (customer view)
async function viewBids(cargoId) {
    const result = await apiCall('api/get_bids.php', { cargo_id: cargoId }, 'POST');
    
    if (result.success && result.bids.length > 0) {
        let message = 'Bids for this cargo:\n\n';
        result.bids.forEach((bid, index) => {
            message += `${index + 1}. ${bid.owner_name} - UGX ${bid.amount.toLocaleString()} - ${bid.message || 'No message'}\n`;
        });
        const selected = prompt(message + '\n\nEnter bid number to accept (or cancel):');
        if (selected && !isNaN(selected) && selected > 0 && selected <= result.bids.length) {
            acceptBid(result.bids[selected - 1].id);
        }
    } else {
        alert('No bids yet for this cargo.');
    }
}

// Accept bid and create escrow
async function acceptBid(bidId) {
    const result = await apiCall('api/accept_bid.php', { bid_id: bidId });
    
    if (result.success) {
        alert('Bid accepted! Please complete payment to release code.');
        window.location.href = `trip_details.html?trip_id=${result.trip_id}`;
    } else {
        alert('Error: ' + result.error);
    }
}

// =====================================================
// PAYMENT & ESCROW FUNCTIONS
// =====================================================

// Process escrow payment
async function processPayment(tripId, amount) {
    const user = getUserSession();
    if (!user) return;
    
    if (!confirm(`Pay UGX ${amount.toLocaleString()} to secure this trip?`)) return;
    
    showLoading('paymentResult');
    
    const result = await apiCall('api/escrow_payment.php', {
        trip_id: tripId,
        amount: amount,
        customer_phone: user.phone
    });
    
    if (result.success) {
        showAlert('paymentResult', 'Payment successful! Trip confirmed.', 'success');
        setTimeout(() => location.reload(), 2000);
    } else {
        showAlert('paymentResult', result.error, 'error');
    }
}

// Release payment (customer gives release code after delivery)
async function releasePayment() {
    const releaseCode = document.getElementById('release_code')?.value;
    const tripId = getUrlParam('trip_id');
    
    if (!releaseCode || !tripId) {
        showAlert('releaseResult', 'Please enter the release code', 'error');
        return;
    }
    
    if (!confirm('Confirm goods were delivered? Payment will be released to transporter.')) return;
    
    showLoading('releaseResult');
    
    const result = await apiCall('api/release_payment.php', {
        trip_id: tripId,
        release_code: releaseCode
    });
    
    if (result.success) {
        showAlert('releaseResult', 'Payment released successfully!', 'success');
        setTimeout(() => location.reload(), 2000);
    } else {
        showAlert('releaseResult', result.error, 'error');
    }
}

// =====================================================
// ASSET MANAGEMENT FUNCTIONS
// =====================================================

// Register new asset
async function registerAsset(event) {
    if (event) event.preventDefault();
    
    const user = getUserSession();
    if (!user || user.user_type !== 'asset_owner') {
        showAlert('registerAssetResult', 'Only asset owners can register assets', 'error');
        return;
    }
    
    const formData = {
        owner_id: user.id,
        asset_type: document.getElementById('asset_type')?.value,
        registration: document.getElementById('registration')?.value,
        capacity_kg: document.getElementById('capacity_kg')?.value,
        capacity_cubic_m: document.getElementById('capacity_cubic_m')?.value,
        current_location: document.getElementById('current_location')?.value,
        current_city: document.getElementById('current_city')?.value,
        daily_rate: document.getElementById('daily_rate')?.value,
        price_per_km: document.getElementById('price_per_km')?.value
    };
    
    showLoading('registerAssetResult');
    
    const result = await apiCall('api/register_asset.php', formData);
    
    if (result.success) {
        showAlert('registerAssetResult', 'Asset registered successfully!', 'success');
        setTimeout(() => {
            window.location.href = 'dashboard.html';
        }, 2000);
    } else {
        showAlert('registerAssetResult', result.error, 'error');
    }
}

// Update asset location
async function updateAssetLocation(event) {
    if (event) event.preventDefault();
    
    const user = getUserSession();
    if (!user) return;
    
    const assetId = document.getElementById('asset_id')?.value || getUrlParam('asset_id');
    
    const formData = {
        asset_id: assetId,
        owner_id: user.id,
        current_location: document.getElementById('current_location')?.value,
        current_city: document.getElementById('current_city')?.value,
        is_returning: document.getElementById('is_returning')?.checked || false,
        intended_return_city: document.getElementById('intended_return_city')?.value
    };
    
    showLoading('locationResult');
    
    const result = await apiCall('api/update_location.php', formData);
    
    if (result.success) {
        showAlert('locationResult', 'Location updated successfully!', 'success');
        setTimeout(() => location.reload(), 1500);
    } else {
        showAlert('locationResult', result.error, 'error');
    }
}

// =====================================================
// ADMIN FUNCTIONS
// =====================================================

// Load admin dashboard
async function loadAdminDashboard() {
    const user = getUserSession();
    if (!user || user.user_type !== 'admin') {
        window.location.href = 'index.html';
        return;
    }
    
    // Load overview stats
    const statsResult = await apiCall('api/get_stats.php', {}, 'POST');
    if (statsResult.success) {
        document.getElementById('totalUsers').textContent = statsResult.stats.total_users || 0;
        document.getElementById('totalAssets').textContent = statsResult.stats.total_assets || 0;
        document.getElementById('totalTrips').textContent = statsResult.stats.total_trips || 0;
        document.getElementById('totalRevenue').textContent = 'UGX ' + (statsResult.stats.total_revenue || 0).toLocaleString();
        document.getElementById('pendingDisputes').textContent = statsResult.stats.pending_disputes || 0;
    }
    
    // Load disputed/flagged trips
    const tripsResult = await apiCall('api/get_trips.php', { status: 'disputed,flagged' }, 'POST');
    if (tripsResult.success && tripsResult.trips.length > 0) {
        let html = '<div class="table-container">\n<table>\n<thead>\n<tr>\n<th>ID</th>\n<th>Customer</th>\n<th>Asset Owner</th>\n<th>Amount</th>\n<th>Status</th>\n<th>Action</th>\n</tr>\n</thead>\n<tbody>';
        tripsResult.trips.forEach(trip => {
            html += `<tr>
                <td>#${trip.id}</td>
                <td>${trip.customer_name || 'N/A'}</td>
                <td>${trip.asset_owner_name || 'N/A'}</td>
                <td>UGX ${(trip.agreed_amount || 0).toLocaleString()}</td>
                <td><span class="badge badge-${trip.status}">${trip.status}</span></td>
                <td><button class="btn btn-sm btn-warning" onclick="flagDispute(${trip.id})">Flag / Resolve</button></td>
            </table>`;
        });
        html += '</tbody>\n</table>\n</div>';
        document.getElementById('disputesList').innerHTML = html;
    } else {
        document.getElementById('disputesList').innerHTML = '<div class="alert alert-success">No active disputes</div>';
    }
}

// Admin flag dispute
async function flagDispute(tripId) {
    const action = prompt('Enter action (hold/flag/resolve/release):');
    const reason = prompt('Enter reason:');
    
    if (!action || !reason) return;
    
    const result = await apiCall('api/flag_dispute.php', {
        trip_id: tripId,
        action: action,
        reason: reason,
        admin_id: getUserSession()?.id
    });
    
    if (result.success) {
        alert('Action completed!');
        location.reload();
    } else {
        alert('Error: ' + result.error);
    }
}

// =====================================================
// AUTHENTICATION FUNCTIONS WITH OTP
// =====================================================

// Store user session
function setUserSession(user) {
    localStorage.setItem('user', JSON.stringify(user));
}

function getUserSession() {
    const user = localStorage.getItem('user');
    return user ? JSON.parse(user) : null;
}

function clearUserSession() {
    localStorage.removeItem('user');
    sessionStorage.removeItem('pendingLogin');
}

function requireAuth() {
    const user = getUserSession();
    if (!user) {
        window.location.href = 'login.html';
        return false;
    }
    return true;
}

// API call helper
async function apiCall(url, data, method = 'POST') {
    try {
        const response = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, error: 'Network error. Please try again.' };
    }
}

// Show alert
function showAlert(elementId, message, type = 'success') {
    const el = document.getElementById(elementId);
    if (el) {
        el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => {
            if (el.innerHTML === `<div class="alert alert-${type}">${message}</div>`) {
                el.innerHTML = '';
            }
        }, 5000);
    }
}

// Show loading
function showLoading(elementId) {
    const el = document.getElementById(elementId);
    if (el) {
        el.innerHTML = '<div class="spinner"></div> Loading...';
    }
}

// Copy release code
function copyReleaseCode(code) {
    navigator.clipboard.writeText(code);
    alert('Release code copied: ' + code);
}

// Get URL parameter
function getUrlParam(param) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(param);
}
// =====================================================
// BROWSE ASSETS FUNCTIONS
// =====================================================

// Load browse assets page
async function loadBrowseAssets() {
    const assetType = getUrlParam('type') || 'all';
    const city = getUrlParam('city') || '';
    
    let url = 'api/get_assets.php?status=available';
    if (assetType !== 'all') url += `&asset_type=${assetType}`;
    if (city) url += `&city=${city}`;
    
    const result = await apiCall(url, {}, 'GET');
    
    const container = document.getElementById('assetsList');
    if (result.success && result.assets.length > 0) {
        let html = '<div class="grid-2">';
        result.assets.forEach(asset => {
            html += `
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:start;">
                        <div>
                            <h4>${asset.asset_type.toUpperCase()} - ${asset.registration}</h4>
                            <p><strong>📍 Location:</strong> ${asset.current_city}</p>
                            <p><strong>⚖️ Capacity:</strong> ${asset.capacity_kg} kg</p>
                            <p><strong>💰 Daily Rate:</strong> UGX ${(asset.daily_rate || 0).toLocaleString()}</p>
                            <p><strong>📏 Per KM:</strong> UGX ${(asset.price_per_km || 0).toLocaleString()}</p>
                            ${asset.is_returning ? '<p><span class="badge badge-success">Returning to ' + asset.intended_return_city + '</span> ⭐ Better rates!</p>' : ''}
                        </div>
                        <button class="btn btn-primary" onclick="contactAssetOwner('${asset.id}', '${asset.owner_id}')">Hire Now</button>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<div class="alert alert-info">No assets found matching your criteria.</div>';
    }
}

function contactAssetOwner(assetId, ownerId) {
    window.location.href = `post_cargo.html?asset_id=${assetId}&owner_id=${ownerId}`;
}

// =====================================================
// PAGE INITIALIZATION
// =====================================================

// Run when page loads
document.addEventListener('DOMContentLoaded', function() {
    const page = window.location.pathname.split('/').pop();
    
    // Load user session display
    const user = getUserSession();
    if (user) {
        const userNameSpan = document.getElementById('userNameDisplay');
        const logoutBtn = document.getElementById('logoutBtn');
        if (userNameSpan) userNameSpan.textContent = user.name;
        if (logoutBtn) logoutBtn.style.display = 'inline-block';
    }
    
    // Initialize based on page
    if (page === 'dashboard.html' && requireAuth()) {
        loadDashboard();
    } else if (page === 'admin.html') {
        loadAdminDashboard();
    } else if (page === 'browse_assets.html') {
        loadBrowseAssets();
    } else if (page === 'trip_details.html') {
        const tripId = getUrlParam('trip_id');
        if (tripId) {
            // Load trip details (implement as needed)
        }
    }
});
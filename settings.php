<?php
session_start();
// include "../db.php"; // Uncomment when you are ready to link settings to the database
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | GREENSPUN SETTINGS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --forest-green: #1a3a32; --light-cream: #f8f9fa; }
        body { background-color: var(--light-cream); font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        /* UPDATED: Slimmer Sidebar Styling */
        .sidebar { width: 230px; height: 100vh; background: var(--forest-green); color: white; position: fixed; z-index: 1040; top: 0; left: 0; transition: transform 0.3s ease; border-right: 1px solid rgba(255,255,255,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); margin: 5px 12px; border-radius: 8px; transition: 0.3s; font-size: 0.9rem;}
        .nav-link:hover, .nav-link.active { background: #2d5a4c; color: white; }
        
        /* UPDATED: Wider Main Content */
        .main-content { margin-left: 230px; padding: 40px; width: calc(100% - 230px); transition: margin-left 0.3s ease, width 0.3s ease; min-height: 100vh; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .form-switch .form-check-input { width: 3em; height: 1.5em; cursor: pointer; }
        .form-switch .form-check-label { cursor: pointer; padding-top: 4px; }

        /* Mobile Header & Overlay */
        .mobile-header { display: none; background: var(--forest-green); color: white; padding: 15px 20px; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1035; backdrop-filter: blur(2px); }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 15px; }
            .mobile-header { display: flex; }
            .sidebar-overlay.show { display: block; }
        }
    </style>
</head>
<body>
    
    <div class="mobile-header">
        <h5 class="mb-0 fw-bold tracking-widest text-uppercase" style="letter-spacing: 2px;">Greenspun</h5>
        <button class="btn btn-link text-white p-0 border-0" onclick="toggleSidebar()">
            <i class="bi bi-list fs-1"></i>
        </button>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="sidebar d-flex flex-column" id="sidebar">
        <div class="p-4 border-bottom border-secondary text-center d-none d-lg-block">
            <h4 class="fw-bold mb-0 mt-2" style="color: #2d5a4c;">GREENSPUN</h4>
            <small class="text-success tracking-widest" style="font-size: 0.65rem; letter-spacing: 2px;">ADMIN PORTAL</small>
        </div>
        
        <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center d-lg-none">
            <span class="fw-bold text-white fs-5">Menu</span>
            <button class="btn btn-link text-white p-0" onclick="toggleSidebar()"><i class="bi bi-x-lg fs-4"></i></button>
        </div>

        <div class="nav flex-column mt-3 flex-grow-1">
            <a href="manage_rooms.php" class="nav-link"><i class="bi bi-door-open me-2"></i> Manage Rooms</a>
            <a href="manage_gallery.php" class="nav-link"><i class="bi bi-images me-2"></i> Manage Gallery</a>
            <a href="booking_details.php" class="nav-link"><i class="bi bi-calendar3 me-2"></i> Bookings</a>
            <a href="settings.php" class="nav-link active"><i class="bi bi-gear me-2"></i> Settings</a>
        </div>
        <div class="p-3 border-top border-secondary text-center">
            <a href="#" class="nav-link text-danger" onclick="showLogoutModal(event)"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <h2 class="fw-bold mb-4"><i class="bi bi-gear me-2 text-secondary"></i>System Settings</h2>
        
        <div class="card p-3 p-md-4 mb-4">
            <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-building text-primary me-2"></i>Property Information</h5>
            <form>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="form-label fw-bold small text-muted">Property Name</label>
                        <input type="text" class="form-control border-secondary border-opacity-25" value="GREENSPUN NATURESTAY RESORT">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Property Type</label>
                        <select class="form-select border-secondary border-opacity-25">
                            <option>Resort</option>
                            <option selected>Nature Stay</option>
                            <option>Hotel</option>
                            <option>Homestay</option>
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <label class="form-label fw-bold small text-muted">Contact Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-secondary border-opacity-25">+91</span>
                            <input type="tel" class="form-control border-secondary border-opacity-25" value="91080 12035">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-muted">Email Address</label>
                        <input type="email" class="form-control border-secondary border-opacity-25" value="info@greenspunnaturestay.com">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Address</label>
                    <textarea class="form-control border-secondary border-opacity-25" rows="2">Beach Road, Near Lighthouse, Kovalam, Thiruvananthapuram, Kerala 695527</textarea>
                </div>
            </form>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-calendar-check text-success me-2"></i>Booking Settings</h5>
                    <form>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted">Check-In Time</label>
                                <input type="time" class="form-control border-secondary border-opacity-25" value="12:00">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted">Check-Out Time</label>
                                <input type="time" class="form-control border-secondary border-opacity-25" value="11:00">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted">Min Stay (Nights)</label>
                                <input type="number" class="form-control border-secondary border-opacity-25" value="1" min="1">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted">Max Stay (Nights)</label>
                                <input type="number" class="form-control border-secondary border-opacity-25" value="30" min="1">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Cancellation Policy</label>
                            <select class="form-select border-secondary border-opacity-25">
                                <option>Free cancellation up to 48 hours before check-in</option>
                                <option selected>Free cancellation up to 24 hours before check-in</option>
                                <option>Non-refundable</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-tags text-warning me-2"></i>Pricing & Taxes</h5>
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Standard Tax / GST (%)</label>
                            <div class="input-group">
                                <input type="number" class="form-control border-secondary border-opacity-25" value="12" min="0">
                                <span class="input-group-text bg-light border-secondary border-opacity-25">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Weekend Surge Charge</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-secondary border-opacity-25">+</span>
                                <input type="number" class="form-control border-secondary border-opacity-25" value="15" min="0">
                                <span class="input-group-text bg-light border-secondary border-opacity-25">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Peak Season Multiplier</label>
                            <select class="form-select border-secondary border-opacity-25">
                                <option value="1.0">No Change (1x)</option>
                                <option value="1.2" selected>+20% (1.2x)</option>
                                <option value="1.5">+50% (1.5x)</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card p-3 p-md-4 mb-4">
            <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-exclamation-triangle text-danger me-2"></i>House Rules</h5>
            <form>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">General Rules</label>
                    <textarea class="form-control border-secondary border-opacity-25" rows="3">No smoking inside rooms. Quiet hours from 10 PM to 7 AM. No pets allowed. Check-in requires valid ID proof.</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small text-muted">Additional Rules</label>
                    <textarea class="form-control border-secondary border-opacity-25" rows="2">Guests are requested to maintain cleanliness. Alcohol consumption is restricted to designated areas.</textarea>
                </div>
            </form>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-bell text-info me-2"></i>Notifications</h5>
                    <div class="form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="emailNotify" checked>
                        <label class="form-check-label ms-2" for="emailNotify">Email alerts for new bookings</label>
                    </div>
                    <div class="form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="smsNotify" checked>
                        <label class="form-check-label ms-2" for="smsNotify">SMS alerts for updates</label>
                    </div>
                    <div class="form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="dailyReport">
                        <label class="form-check-label ms-2" for="dailyReport">Daily occupancy report email</label>
                    </div>
                    <div class="form-switch">
                        <input class="form-check-input" type="checkbox" id="promoNotify">
                        <label class="form-check-label ms-2" for="promoNotify">Marketing & Promo updates</label>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-credit-card text-success me-2"></i>Payments</h5>
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">Default Currency</label>
                            <select class="form-select border-secondary border-opacity-25">
                                <option selected>INR (₹)</option>
                                <option>USD ($)</option>
                                <option>EUR (€)</option>
                                <option>GBP (£)</option>
                            </select>
                        </div>
                        <label class="form-label fw-bold small text-muted d-block mb-2">Accepted Methods</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="cash" checked>
                            <label class="form-check-label" for="cash">Cash at Property</label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="upi" checked>
                            <label class="form-check-label" for="upi">UPI / QR Code</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="card" checked>
                            <label class="form-check-label" for="card">Credit / Debit Card</label>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-share text-primary me-2"></i>Social Media</h5>
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted"><i class="bi bi-instagram text-danger me-1"></i> Instagram Link</label>
                            <input type="url" class="form-control form-control-sm border-secondary border-opacity-25" placeholder="https://instagram.com/yourpage">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted"><i class="bi bi-facebook text-primary me-1"></i> Facebook Link</label>
                            <input type="url" class="form-control form-control-sm border-secondary border-opacity-25" placeholder="https://facebook.com/yourpage">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-bold small text-muted"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp Number</label>
                            <input type="tel" class="form-control form-control-sm border-secondary border-opacity-25" placeholder="e.g., +919876543210">
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card p-3 p-md-4 h-100 bg-light border">
                    <h5 class="mb-4 fw-bold text-dark"><i class="bi bi-shield-lock text-secondary me-2"></i>Security & System</h5>
                    
                    <div class="mb-4 border-bottom pb-3">
                        <div class="form-switch d-flex align-items-center gap-2">
                            <input class="form-check-input bg-danger border-danger" type="checkbox" id="maintenanceMode">
                            <label class="form-check-label fw-bold text-danger" for="maintenanceMode">Website Maintenance Mode</label>
                        </div>
                        <small class="text-muted ms-5 d-block">Turn this on to temporarily disable new bookings on the website.</small>
                    </div>

                    <div>
                        <label class="form-label fw-bold small text-muted">Admin Account Security</label>
                        <button class="btn btn-outline-dark btn-sm w-100 fw-bold"><i class="bi bi-key me-1"></i> Change Admin Password</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mb-4">
            <button class="btn btn-secondary px-4">Cancel</button>
            <button class="btn btn-success px-4 fw-bold" onclick="saveSettings()">
                <i class="bi bi-check-circle me-1"></i> Save All Settings
            </button>
        </div>
    </div>

    <div class="modal fade" id="logoutModal" tabindex="-1">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content text-center border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Logout</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-0 text-dark fw-bold">Are you sure you want to logout?</p>
                </div>
                <div class="modal-footer justify-content-center border-0 pb-4">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger rounded-pill px-4" onclick="window.location.href='../logout.php'">Logout</button>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-success shadow-sm position-fixed top-0 end-0 m-3" id="successAlert" style="display: none; z-index: 9999;">
        <i class="bi bi-check-circle-fill me-2"></i><span id="successMessage">Settings saved successfully!</span>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- Mobile Sidebar Toggle ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Show logout confirmation modal
        function showLogoutModal(event) {
            event.preventDefault();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('logoutModal')).show();
        }
        
        // Save Settings function
        function saveSettings() {
            const btn = event.target;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
            btn.disabled = true;

            // Future logic: Send data to DB here via fetch()
            
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
                showSuccess('All system settings saved securely!');
            }, 1000);
        }

        // Show success message
        function showSuccess(message) {
            const alert = document.getElementById('successAlert');
            document.getElementById('successMessage').textContent = message;
            alert.style.display = 'block';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>
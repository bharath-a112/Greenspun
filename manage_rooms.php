<?php include "admin_security.php";?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | GREENSPUN NATURESTAY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --forest-green: #1a3a32; --light-cream: #f8f9fa; }
        body { background-color: var(--light-cream); font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        /* UPDATED: Slimmer Sidebar */
        .sidebar { width: 230px; height: 100vh; background: var(--forest-green); color: white; position: fixed; z-index: 1040; top: 0; left: 0; transition: transform 0.3s ease; border-right: 1px solid rgba(255,255,255,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); margin: 5px 12px; border-radius: 8px; transition: 0.3s; font-size: 0.9rem;}
        .nav-link:hover, .nav-link.active { background: #2d5a4c; color: white; }
        
        /* UPDATED: Wider Main Content */
        .main-content { margin-left: 230px; padding: 40px; width: calc(100% - 230px); transition: margin-left 0.3s ease, width 0.3s ease; min-height: 100vh; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .room-img { width: 80px; height: 60px; object-fit: cover; border-radius: 6px; }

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
            .room-img { width: 60px; height: 45px; }
            .header-actions { flex-direction: column; align-items: stretch !important; gap: 15px; }
            .header-actions button { width: 100%; }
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
            <small class="text-success tracking-widest" style="font-size: 0.65rem;">ADMIN PORTAL</small>
        </div>
        
        <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center d-lg-none">
            <span class="fw-bold text-white fs-5">Menu</span>
            <button class="btn btn-link text-white p-0" onclick="toggleSidebar()"><i class="bi bi-x-lg fs-4"></i></button>
        </div>

        <div class="nav flex-column mt-3 flex-grow-1">
            <a href="manage_rooms.php" class="nav-link active"><i class="bi bi-door-open me-2"></i> Manage Rooms</a>
            <a href="manage_gallery.php" class="nav-link"><i class="bi bi-images me-2"></i> Manage Gallery</a>
            <a href="booking_details.php" class="nav-link"><i class="bi bi-calendar3 me-2"></i> Bookings</a>
            <a href="settings.php" class="nav-link"><i class="bi bi-gear me-2"></i> Settings</a>
        </div>
        <div class="p-3 border-top border-secondary text-center">
            <a href="#" class="nav-link text-danger" onclick="showLogoutModal(event)"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 header-actions flex-wrap gap-3">
            <h2 class="fw-bold mb-0"><i class="bi bi-building me-2"></i>Manage Rooms</h2>
            <div>
                <button class="btn btn-dark px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                    <i class="bi bi-plus-circle me-1"></i> Add New Room
                </button>
            </div>
        </div>
        
        <?php
        include "../db.php";
        $total = $conn->query("SELECT COUNT(*) as total FROM rooms")->fetch_assoc()['total'];
        $available = $conn->query("SELECT COUNT(*) as total FROM rooms WHERE status='Available'")->fetch_assoc()['total'];
        $occupied = $conn->query("SELECT COUNT(*) as total FROM rooms WHERE status='Occupied'")->fetch_assoc()['total'];
        $maintenance = $conn->query("SELECT COUNT(*) as total FROM rooms WHERE status='Maintenance'")->fetch_assoc()['total'];
        ?>
        
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1 text-truncate">Total Rooms</h6><h3 class="mb-0 text-dark"><?= $total ?></h3></div></div>
            <div class="col-6 col-md-3"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1 text-truncate">Available</h6><h3 class="text-success mb-0"><?= $available ?></h3></div></div>
            <div class="col-6 col-md-3"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1 text-truncate">Occupied</h6><h3 class="text-warning mb-0"><?= $occupied ?></h3></div></div>
            <div class="col-6 col-md-3"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1 text-truncate">Maintenance</h6><h3 class="text-danger mb-0"><?= $maintenance ?></h3></div></div>
        </div>

        <div class="card p-3 p-md-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="m-0 fs-6 fs-md-5"><i class="bi bi-list-ul me-2"></i>All Rooms</h5>
                <span class="badge bg-light text-dark border">Pricing: Per Head</span>
            </div>
            
            <div class="table-responsive">
                <table class="table align-middle text-nowrap" id="roomsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Room Name</th>
                            <th>Type</th>
                            <th>Capacity</th>
                            <th>Price / Adult</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="roomsTableBody">
                    <?php
                    $result = $conn->query("SELECT * FROM rooms ORDER BY id DESC");
                    if($result->num_rows > 0){
                        while($row = $result->fetch_assoc()){
                            $img_path = (strpos($row['image'], 'http') !== false) ? $row['image'] : "../uploads/" . $row['image'];
                            $m_adults = isset($row['max_adults']) ? $row['max_adults'] : 2;
                            $m_children = isset($row['max_children']) ? $row['max_children'] : 0;
                            
                            // Clean data for JavaScript modals
                            $modalData = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr>
                        <td><img src="<?= $img_path ?>" class="room-img" onerror="this.src='../images/logo.png';"></td>
                        <td><strong class="text-dark"><?= htmlspecialchars($row['room_name']) ?></strong><br><small class="text-muted">No. <?= htmlspecialchars($row['room_number']) ?></small></td>
                        <td><?= htmlspecialchars($row['type']) ?></td>
                        <td><span class="badge bg-secondary"><?= $m_adults ?>A, <?= $m_children ?>C</span></td>
                        <td>
                            <div class="text-success fw-bold">₹<?= number_format($row['price']) ?></div>
                            <small class="text-muted" style="font-size:0.7rem;">Child: 50%</small>
                        </td>
                        <td>
                            <select class="form-select form-select-sm" onchange="updateStatus(<?= $row['id'] ?>, this.value)">
                                <option value="Available" <?= $row['status']=='Available'?'selected':'' ?>>Available</option>
                                <option value="Occupied" <?= $row['status']=='Occupied'?'selected':'' ?>>Occupied</option>
                                <option value="Maintenance" <?= $row['status']=='Maintenance'?'selected':'' ?>>Maintenance</option>
                            </select>
                        </td>
                        <td>
                            <div class="btn-group">
                                <button class="btn btn-sm btn-outline-primary" onclick='viewRoom(<?= $modalData ?>)' title="View"><i class="bi bi-eye"></i></button>
                                <button class="btn btn-sm btn-outline-warning text-dark" onclick='editRoom(<?= $modalData ?>)' title="Edit"><i class="bi bi-pencil-square"></i></button>
                                <a href="delete_room.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this room?')" title="Delete"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php } } else { echo "<tr><td colspan='7' class='text-center py-4 text-muted'>No rooms found. Add one above!</td></tr>"; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewRoomModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-dark text-white" style="border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title"><i class="bi bi-door-open me-2"></i><span id="v_room_name"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row mb-3">
                        <div class="col-6">
                            <small class="text-muted fw-bold d-block">Room Number</small>
                            <span class="fs-5 fw-bold" id="v_room_num"></span>
                        </div>
                        <div class="col-6 text-end">
                            <small class="text-muted fw-bold d-block">Price / Adult</small>
                            <span class="fs-5 fw-bold text-success">₹<span id="v_price"></span></span>
                        </div>
                    </div>
                    <div class="bg-light p-3 rounded border mb-3">
                        <h6 class="fw-bold small text-muted mb-2">MAX CAPACITY</h6>
                        <span class="badge bg-primary fs-6 me-2"><i class="bi bi-person-standing"></i> <span id="v_adults"></span> Adults</span>
                        <span class="badge bg-info fs-6 text-dark"><i class="bi bi-person-hearts"></i> <span id="v_children"></span> Children</span>
                    </div>
                    <table class="table table-sm table-borderless mb-3 small">
                        <tr><td class="text-muted w-50">Room Type</td><td class="fw-bold text-end" id="v_type"></td></tr>
                        <tr><td class="text-muted">Washrooms</td><td class="fw-bold text-end" id="v_wash"></td></tr>
                        <tr><td class="text-muted">Dressing Rooms</td><td class="fw-bold text-end" id="v_dress"></td></tr>
                        <tr><td class="text-muted">Sit-outs / Balcony</td><td class="fw-bold text-end" id="v_sit"></td></tr>
                    </table>
                    <h6 class="fw-bold small text-muted">DESCRIPTION</h6>
                    <p class="small text-dark mb-0" id="v_desc"></p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editRoomModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2"></i>Edit Room Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="editRoomForm">
                        <input type="hidden" id="editRoomId">
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold small">Room Name *</label>
                                <input type="text" class="form-control" id="editRoomName" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Room Number *</label>
                                <input type="text" class="form-control" id="editRoomNumber" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold small">Room Type *</label>
                                <select class="form-select" id="editRoomType" required>
                                    <option>Single Bed</option>
                                    <option>Double Bed</option>
                                    <option>Queen Bed</option>
                                    <option>King Bed</option>
                                    <option>Family Suite</option>
                                    <option>Bungalow</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Price per Adult (₹) *</label>
                                <input type="number" class="form-control" id="editRoomPrice" required min="0">
                                <small class="text-muted d-block mt-1"><i class="bi bi-info-circle"></i> Children are charged 50%</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold text-success small">Max Adults *</label>
                                <select class="form-select border-success" id="editMaxAdults" required>
                                    <option value="1">1 Adult</option><option value="2">2 Adults</option>
                                    <option value="3">3 Adults</option><option value="4">4 Adults</option>
                                    <option value="5">5 Adults</option><option value="6">6 Adults</option>
                                    <option value="7">7 Adults</option><option value="8">8 Adults</option>
                                    <option value="9">9 Adults</option><option value="10">10 Adults</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success small">Max Children *</label>
                                <select class="form-select border-success" id="editMaxChildren" required>
                                    <option value="0">0 Children</option><option value="1">1 Child</option>
                                    <option value="2">2 Children</option><option value="3">3 Children</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 bg-light p-3 rounded-3 border">
                            <h6 class="mb-3 text-success fw-bold small"><i class="bi bi-info-square me-2"></i>Room Layout</h6>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="form-label small text-muted">Washrooms</label>
                                <input type="number" class="form-control form-control-sm" id="editWashrooms" min="0">
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="form-label small text-muted">Dressing Rooms</label>
                                <input type="number" class="form-control form-control-sm" id="editDressingRooms" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Sit-outs / Balcony</label>
                                <input type="number" class="form-control form-control-sm" id="editSitouts" min="0">
                            </div>
                            <div class="col-12 mt-3">
                                <label class="form-label small text-muted">Description</label>
                                <textarea class="form-control" id="editRoomDescription" rows="2"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pb-4 pe-4">
                    <button type="button" class="btn btn-secondary w-100 w-md-auto mb-2 mb-md-0" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning w-100 w-md-auto fw-bold" onclick="updateRoomData()"><i class="bi bi-save me-1"></i> Update Room</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addRoomModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Room</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <form id="addRoomForm">
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold small">Room Name *</label>
                                <input type="text" class="form-control" id="addRoomName" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Room Number *</label>
                                <input type="text" class="form-control" id="addRoomNumber" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold small">Room Type *</label>
                                <select class="form-select" id="addRoomType" required>
                                    <option value="">Select Type</option>
                                    <option>Single Bed</option>
                                    <option>Double Bed</option>
                                    <option>Queen Bed</option>
                                    <option>King Bed</option>
                                    <option>Family Suite</option>
                                    <option>Bungalow</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Price per Adult (₹) *</label>
                                <input type="number" class="form-control" id="addRoomPrice" required min="0">
                                <small class="text-muted d-block mt-1"><i class="bi bi-info-circle"></i> Children are charged 50%</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold text-success small">Max Adults *</label>
                                <select class="form-select border-success" id="addMaxAdults" required>
                                    <option value="1">1 Adult</option><option value="2" selected>2 Adults</option>
                                    <option value="3">3 Adults</option><option value="4">4 Adults</option>
                                    <option value="5">5 Adults</option><option value="6">6 Adults</option>
                                    <option value="7">7 Adults</option><option value="8">8 Adults</option>
                                    <option value="9">9 Adults</option><option value="10">10 Adults</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success small">Max Children *</label>
                                <select class="form-select border-success" id="addMaxChildren" required>
                                    <option value="0" selected>0 Children</option><option value="1">1 Child</option>
                                    <option value="2">2 Children</option><option value="3">3 Children</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3 bg-light p-3 rounded-3 border">
                            <h6 class="mb-3 text-success fw-bold small"><i class="bi bi-info-square me-2"></i>Room Layout</h6>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="form-label small text-muted">Washrooms</label>
                                <input type="number" class="form-control form-control-sm" id="addWashrooms" value="1" min="0">
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="form-label small text-muted">Dressing Rooms</label>
                                <input type="number" class="form-control form-control-sm" id="addDressingRooms" value="0" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-muted">Sit-outs / Balcony</label>
                                <input type="number" class="form-control form-control-sm" id="addSitouts" value="0" min="0">
                            </div>
                            <div class="col-12 mt-3">
                                <label class="form-label small text-muted">Description</label>
                                <textarea class="form-control" id="addRoomDescription" rows="2" placeholder="Briefly describe the room..."></textarea>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-12 bg-light p-3 p-md-4 rounded-3 border border-primary border-opacity-25 text-center">
                                <i class="bi bi-cloud-arrow-up display-4 text-primary mb-2"></i>
                                <label class="form-label fw-bold d-block fs-6">Upload Room Media *</label>
                                <input type="file" class="form-control form-control-sm border-primary mx-auto" id="addRoomMedia" accept="image/*, video/*" multiple required style="max-width: 400px;">
                            </div>
                        </div>

                    </form>
                </div>
                <div class="modal-footer border-0 pb-4 pe-4">
                    <button type="button" class="btn btn-secondary w-100 w-md-auto mb-2 mb-md-0" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success w-100 w-md-auto" onclick="saveRoom()"><i class="bi bi-check-circle me-1"></i> Save Room</button>
                </div>
            </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // --- Mobile Sidebar Toggle ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function showLogoutModal(event) {
            event.preventDefault();
            new bootstrap.Modal(document.getElementById('logoutModal')).show();
        }

        // ==========================================
        // VIEW & EDIT ROOM MODALS
        // ==========================================
        function viewRoom(data) {
            document.getElementById('v_room_name').innerText = data.room_name;
            document.getElementById('v_room_num').innerText = data.room_number;
            document.getElementById('v_price').innerText = Number(data.price).toLocaleString('en-IN');
            document.getElementById('v_adults').innerText = data.max_adults || 2;
            document.getElementById('v_children').innerText = data.max_children || 0;
            document.getElementById('v_type').innerText = data.type;
            document.getElementById('v_wash').innerText = data.washrooms || 0;
            document.getElementById('v_dress').innerText = data.dressing_rooms || 0;
            document.getElementById('v_sit').innerText = data.sitouts || 0;
            document.getElementById('v_desc').innerText = data.description || "No description provided.";
            
            new bootstrap.Modal(document.getElementById('viewRoomModal')).show();
        }

        function editRoom(data) {
            document.getElementById('editRoomId').value = data.id;
            document.getElementById('editRoomName').value = data.room_name;
            document.getElementById('editRoomNumber').value = data.room_number;
            document.getElementById('editRoomType').value = data.type;
            document.getElementById('editRoomPrice').value = data.price;
            document.getElementById('editMaxAdults').value = data.max_adults || 2;
            document.getElementById('editMaxChildren').value = data.max_children || 0;
            document.getElementById('editWashrooms').value = data.washrooms || 1;
            document.getElementById('editDressingRooms').value = data.dressing_rooms || 0;
            document.getElementById('editSitouts').value = data.sitouts || 0;
            document.getElementById('editRoomDescription').value = data.description || "";

            new bootstrap.Modal(document.getElementById('editRoomModal')).show();
        }

        // ==========================================
        // UPDATE ROOM (Save Edits)
        // ==========================================
        function updateRoomData() {
            const formData = new FormData();
            formData.append('edit_id', document.getElementById('editRoomId').value);
            formData.append('room_name', document.getElementById('editRoomName').value);
            formData.append('room_number', document.getElementById('editRoomNumber').value);
            formData.append('type', document.getElementById('editRoomType').value);
            formData.append('price', document.getElementById('editRoomPrice').value);
            formData.append('max_adults', document.getElementById('editMaxAdults').value);
            formData.append('max_children', document.getElementById('editMaxChildren').value);
            formData.append('washrooms', document.getElementById('editWashrooms').value);
            formData.append('dressing_rooms', document.getElementById('editDressingRooms').value);
            formData.append('sitouts', document.getElementById('editSitouts').value);
            formData.append('description', document.getElementById('editRoomDescription').value);

            const btn = event.target;
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Updating...'; 
            btn.disabled = true;

            fetch("update_room.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.text())
            .then(data => {
                if (data.includes("success")) {
                    alert("Room details updated successfully!");
                    location.reload(); 
                } else {
                    alert("Error updating room: " + data);
                    btn.innerHTML = orig; btn.disabled = false;
                }
            });
        }

        // ==========================================
        // ADVANCED SAVE ROOM FUNCTION
        // ==========================================
        function saveRoom() {
            const name = document.getElementById("addRoomName").value.trim();
            const number = document.getElementById("addRoomNumber").value.trim();
            const type = document.getElementById("addRoomType").value;
            const price = document.getElementById("addRoomPrice").value;
            const maxAdults = document.getElementById("addMaxAdults").value;
            const maxChildren = document.getElementById("addMaxChildren").value;
            const washrooms = document.getElementById("addWashrooms").value;
            const dressingRooms = document.getElementById("addDressingRooms").value;
            const sitouts = document.getElementById("addSitouts").value;
            const description = document.getElementById("addRoomDescription").value.trim();
            const mediaFiles = document.getElementById("addRoomMedia").files;

            if(!name || !number || !type || !price || mediaFiles.length === 0) {
                alert("Please fill in all required fields and select at least one media file.");
                return;
            }

            const formData = new FormData();
            formData.append("room_name", name);
            formData.append("room_number", number);
            formData.append("type", type);
            formData.append("price", price);
            formData.append("max_adults", maxAdults);
            formData.append("max_children", maxChildren);
            formData.append("washrooms", washrooms);
            formData.append("dressing_rooms", dressingRooms);
            formData.append("sitouts", sitouts);
            formData.append("description", description);

            for (let i = 0; i < mediaFiles.length; i++) {
                formData.append("media_files[]", mediaFiles[i]); 
            }

            const btn = event.target;
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...'; 
            btn.disabled = true;

            fetch("add_room.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.text())
            .then(data => {
                if (data.includes("success")) {
                    alert("Room and all media added successfully!");
                    location.reload(); 
                } else {
                    alert("Error saving room: " + data);
                    btn.innerHTML = orig; btn.disabled = false;
                }
            })
            .catch(err => {
                alert("Network error. Your files might exceed server limits.");
                btn.innerHTML = orig; btn.disabled = false;
            });
        }

        // ==========================================
        // UPDATE STATUS FUNCTION
        // ==========================================
        function updateStatus(id, status){
            const formData = new FormData();
            formData.append("id", id);
            formData.append("status", status);

            fetch("update_status.php", {
                method: "POST",
                body: formData
            })
            .then(res => res.text())
            .then(data => {
                if(!data.includes("success")) {
                    alert("Failed to update status.");
                }
            });
        }
    </script>
</body>
</html>
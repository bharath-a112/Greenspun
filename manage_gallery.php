<?php
session_start();
include "../db.php";
include "admin_security.php";

// Fetch Stats
$total_photos = $conn->query("SELECT COUNT(*) as c FROM gallery")->fetch_assoc()['c'];
$total_rooms_img = $conn->query("SELECT COUNT(*) as c FROM gallery WHERE category='rooms'")->fetch_assoc()['c'];
$total_nearby = $conn->query("SELECT COUNT(*) as c FROM gallery WHERE category='nearby'")->fetch_assoc()['c'];

// Fetch all available rooms for dropdowns
$rooms_list = $conn->query("SELECT id, room_name, room_number FROM rooms ORDER BY room_name ASC");
$rooms_array = [];
while($r = $rooms_list->fetch_assoc()) { $rooms_array[] = $r; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | GREENSPUN GALLERY</title>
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
        
        /* Gallery Cards */
        .gallery-img { width: 100%; height: 220px; object-fit: cover; border-radius: 10px; transition: transform 0.3s; }
        .gallery-item { position: relative; overflow: hidden; border-radius: 10px; cursor: pointer; box-shadow: 0 4px 8px rgba(0,0,0,0.1);}
        .gallery-item:hover .gallery-img { transform: scale(1.05); }
        .gallery-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.6); display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0; transition: 0.3s; color: white; padding: 15px;}
        .gallery-item:hover .gallery-overlay { opacity: 1; }
        
        /* Custom Tabs */
        .nav-pills .nav-link { color: #6c757d; font-weight: 600; border-radius: 50px; padding: 10px 25px; white-space: nowrap; }
        .nav-pills .nav-link.active { background-color: var(--forest-green); color: white; }
        .tabs-wrapper { overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch; padding-bottom: 5px; }
        .tabs-wrapper::-webkit-scrollbar { display: none; }

        /* Mobile Header & Overlay */
        .mobile-header { display: none; background: var(--forest-green); color: white; padding: 15px 20px; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1035; backdrop-filter: blur(2px); }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex; }
            .sidebar-overlay.show { display: block; }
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
            <a href="manage_rooms.php" class="nav-link"><i class="bi bi-door-open me-2"></i> Manage Rooms</a>
            <a href="manage_gallery.php" class="nav-link active"><i class="bi bi-images me-2"></i> Manage Gallery</a>
            <a href="booking_details.php" class="nav-link"><i class="bi bi-calendar3 me-2"></i> Bookings</a>
            <a href="settings.php" class="nav-link"><i class="bi bi-gear me-2"></i> Settings</a>
        </div>
        <div class="p-3 border-top border-secondary text-center">
            <a href="#" class="nav-link text-danger" onclick="showLogoutModal(event)"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 header-actions flex-wrap gap-3">
            <h2 class="fw-bold mb-0"><i class="bi bi-images me-2"></i>Manage Gallery</h2>
            <button class="btn btn-dark px-4 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="bi bi-cloud-upload me-1"></i> Upload Media
            </button>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1">Total Media</h6><h3 class="mb-0 text-dark"><?= $total_photos ?></h3></div></div>
            <div class="col-6 col-md-4"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1">Room Photos</h6><h3 class="mb-0 text-success"><?= $total_rooms_img ?></h3></div></div>
            <div class="col-6 col-md-4"><div class="card p-3 bg-white text-center text-md-start"><h6 class="text-muted mb-1">Nearby Places</h6><h3 class="mb-0 text-primary"><?= $total_nearby ?></h3></div></div>
        </div>

        <div class="tabs-wrapper mb-4">
            <ul class="nav nav-pills bg-white p-2 rounded-pill shadow-sm d-inline-flex" id="galleryTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#rooms-tab" type="button" role="tab">Room Gallery</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="pill" data-bs-target="#nearby-tab" type="button" role="tab">Nearby Places</button>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="galleryTabsContent">
            
            <div class="tab-pane fade show active" id="rooms-tab" role="tabpanel">
                <div class="card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center gap-2 gap-md-3">
                        <label class="fw-bold text-muted mb-0">Filter by Room:</label>
                        <select class="form-select w-100 w-md-auto" style="max-width: 300px;" onchange="filterRooms(this.value)">
                            <option value="all">All Rooms</option>
                            <?php foreach($rooms_array as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= $r['room_name'] ?> (No. <?= $r['room_number'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 g-md-4">
                    <?php
                    $r_img = $conn->query("SELECT g.*, r.room_name FROM gallery g LEFT JOIN rooms r ON g.room_id = r.id WHERE g.category='rooms' ORDER BY g.id DESC");
                    if($r_img->num_rows > 0): while($img = $r_img->fetch_assoc()):
                        $modalData = htmlspecialchars(json_encode($img), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 room-card" data-roomid="<?= $img['room_id'] ?>">
                        <div class="gallery-item">
                            <img src="../uploads/<?= $img['image_path'] ?>" class="gallery-img">
                            <div class="gallery-overlay">
                                <h6 class="fw-bold mb-1 text-center w-100"><?= $img['room_name'] ?? 'General Room' ?></h6>
                                <p class="small mb-3 text-truncate w-100 text-center"><?= $img['title'] ?></p>
                                <button class="btn btn-light btn-sm fw-bold px-3 w-75" onclick='viewImage(<?= $modalData ?>, "../uploads/<?= $img['image_path'] ?>")'>View Details</button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                        <div class="col-12 text-center py-4 text-muted">No room images uploaded yet.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade" id="nearby-tab" role="tabpanel">
                <div class="row g-3 g-md-4">
                    <?php
                    $n_img = $conn->query("SELECT * FROM gallery WHERE category='nearby' ORDER BY id DESC");
                    if($n_img->num_rows > 0): while($img = $n_img->fetch_assoc()):
                        $modalData = htmlspecialchars(json_encode($img), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="gallery-item">
                            <img src="../uploads/<?= $img['image_path'] ?>" class="gallery-img" style="height: 250px;">
                            <div class="gallery-overlay">
                                <h5 class="fw-bold mb-1 text-warning text-center"><i class="bi bi-geo-alt-fill"></i> <?= $img['title'] ?></h5>
                                <button class="btn btn-light btn-sm fw-bold mt-3 px-3 w-75" onclick='viewImage(<?= $modalData ?>, "../uploads/<?= $img['image_path'] ?>")'>Read Description</button>
                            </div>
                        </div>
                        <div class="mt-2 bg-white p-3 rounded shadow-sm border">
                            <h6 class="fw-bold mb-1"><?= $img['title'] ?></h6>
                            <p class="text-muted small mb-0 text-truncate"><?= $img['description'] ?></p>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                        <div class="col-12 text-center py-4 text-muted">No nearby places uploaded yet.</div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <div class="modal fade" id="viewImageModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Media Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0">
                        <div class="col-12 col-md-7 bg-light d-flex align-items-center justify-content-center p-3">
                            <img src="" id="v_src" class="img-fluid rounded shadow-sm" style="max-height: 400px; width: 100%; object-fit: contain;">
                        </div>
                        <div class="col-12 col-md-5 p-4">
                            <h4 class="fw-bold mb-1 text-success" id="v_title"></h4>
                            <span class="badge bg-secondary mb-3 text-uppercase" id="v_cat"></span>
                            
                            <div id="v_room_container" style="display:none;">
                                <h6 class="fw-bold text-muted small mt-2">LINKED ROOM</h6>
                                <p id="v_room" class="small fw-bold text-dark"></p>
                            </div>

                            <div id="v_nearby_container" style="display:none;">
                                <h6 class="fw-bold text-muted small mt-2">DISTANCE FROM RESORT</h6>
                                <p id="v_dist" class="small fw-bold text-dark"></p>
                                <h6 class="fw-bold text-muted small mt-2">PEAK SEASON</h6>
                                <p id="v_season" class="small fw-bold text-dark"></p>
                            </div>

                            <h6 class="fw-bold text-muted small mt-2">DESCRIPTION</h6>
                            <p id="v_desc" class="small text-dark"></p>
                            <h6 class="fw-bold text-muted small mt-4">FILE CODE WORD</h6>
                            <p id="v_file" class="small font-monospace bg-light p-2 border rounded text-break"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-cloud-upload me-2"></i>Upload Media</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Section *</label>
                        <select class="form-select border-success" id="uploadCategory" onchange="toggleRoomSelect(this.value)">
                            <option value="">Choose where to upload...</option>
                            <option value="rooms">Specific Room Image</option>
                            <option value="nearby">Nearby Place / Attraction</option>
                        </select>
                    </div>

                    <div class="mb-3" id="roomSelectDiv" style="display: none;">
                        <label class="form-label fw-bold">Select Specific Room *</label>
                        <select class="form-select" id="uploadRoomId">
                            <option value="">Select Room...</option>
                            <?php foreach($rooms_array as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= $r['room_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold" id="titleLabel">Image Title *</label>
                        <input type="text" class="form-control" id="uploadTitle" placeholder="e.g., Bathroom, or Abbey Falls">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select File *</label>
                        <input type="file" class="form-control" id="uploadFile" accept="image/*,video/*">
                    </div>

                    <div id="nearbyDetailsDiv" style="display: none;" class="bg-light p-3 rounded border mb-3">
                        <h6 class="text-success fw-bold small mb-3"><i class="bi bi-geo-alt-fill"></i> Nearby Place Details</h6>
                        <div class="mb-2">
                            <label class="form-label fw-bold small">Distance from Resort</label>
                            <input type="text" class="form-control form-control-sm" id="uploadDistance" placeholder="e.g., 5 km, 15 min drive">
                        </div>
                        <div>
                            <label class="form-label fw-bold small">Peak Season / Best Time</label>
                            <input type="text" class="form-control form-control-sm" id="uploadSeason" placeholder="e.g., Oct to March, Year-round">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Detailed Description</label>
                        <textarea class="form-control" id="uploadDescription" rows="3" placeholder="Enter details about this place or room..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 pe-4">
                    <button type="button" class="btn btn-secondary w-100 w-md-auto mb-2 mb-md-0" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success w-100 w-md-auto" onclick="uploadSingleFile()"><i class="bi bi-cloud-upload"></i> Upload</button>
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

        // Show logout confirmation modal
        function showLogoutModal(event) {
            event.preventDefault();
            new bootstrap.Modal(document.getElementById('logoutModal')).show();
        }

        // Toggle Fields based on Category
        function toggleRoomSelect(val) {
            document.getElementById('roomSelectDiv').style.display = (val === 'rooms') ? 'block' : 'none';
            document.getElementById('nearbyDetailsDiv').style.display = (val === 'nearby') ? 'block' : 'none';
            document.getElementById('titleLabel').innerText = (val === 'nearby') ? 'Name of Place *' : 'Image Title *';
        }

        // Filter Rooms in Tab
        function filterRooms(roomId) {
            const items = document.querySelectorAll('.room-card');
            items.forEach(item => {
                if (roomId === 'all' || item.getAttribute('data-roomid') === roomId) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // View Modal Data
        function viewImage(data, imgPath) {
            document.getElementById('v_src').src = imgPath;
            document.getElementById('v_title').textContent = data.title;
            document.getElementById('v_cat').textContent = data.category;
            document.getElementById('v_desc').textContent = data.description || "No description provided.";
            document.getElementById('v_file').textContent = data.image_path;

            if(data.category === 'rooms' && data.room_name) {
                document.getElementById('v_room_container').style.display = 'block';
                document.getElementById('v_room').textContent = data.room_name;
            } else {
                document.getElementById('v_room_container').style.display = 'none';
            }

            if(data.category === 'nearby') {
                document.getElementById('v_nearby_container').style.display = 'block';
                document.getElementById('v_dist').textContent = data.distance_km || "Not specified";
                document.getElementById('v_season').textContent = data.peak_season || "Not specified";
            } else {
                document.getElementById('v_nearby_container').style.display = 'none';
            }

            new bootstrap.Modal(document.getElementById('viewImageModal')).show();
        }

        // Upload Logic
        function uploadSingleFile() {
            const fileInput = document.getElementById('uploadFile');
            const category = document.getElementById('uploadCategory').value;
            const roomId = document.getElementById('uploadRoomId').value;
            const title = document.getElementById('uploadTitle').value.trim();
            const desc = document.getElementById('uploadDescription').value.trim();
            const dist = document.getElementById('uploadDistance').value.trim();
            const season = document.getElementById('uploadSeason').value.trim();

            if (!category) { alert("Please select a section."); return; }
            if (category === 'rooms' && !roomId) { alert("Please select which room this belongs to."); return; }
            if (!title) { alert("Please provide a title."); return; }
            if (fileInput.files.length === 0) { alert("Please select a file."); return; }

            const formData = new FormData();
            formData.append("file", fileInput.files[0]); 
            formData.append("category", category);
            formData.append("room_id", roomId);
            formData.append("title", title);
            formData.append("description", desc);
            formData.append("distance", dist);
            formData.append("season", season);

            const btn = event.target;
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Uploading...'; 
            btn.disabled = true;

            fetch("add_gallery.php", { method: "POST", body: formData })
            .then(res => res.text())
            .then(data => {
                if(data.includes("success")){
                    alert("Uploaded successfully!"); location.reload();
                } else {
                    alert(data); btn.innerHTML = orig; btn.disabled = false;
                }
            });
        }
    </script>
</body>
</html>
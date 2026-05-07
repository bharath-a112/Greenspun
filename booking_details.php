<?php 
// 1. DATABASE CONNECTION
session_start();
include "../db.php";
include "admin_security.php"; 

// ==========================================
// 2. ACTION HANDLERS
// ==========================================

// Handle Quick Actions (Cancel / Mark Paid via URL)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    if($action == 'cancel') {
        $conn->query("UPDATE bookings SET status='Cancelled' WHERE id=$id");
    } elseif($action == 'mark_paid') {
        $conn->query("UPDATE bookings SET payment_status='Paid' WHERE id=$id");
    }
    header("Location: booking_details.php");
    exit();
}

// Handle Edit Booking Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_booking_id'])) {
    $b_id = intval($_POST['edit_booking_id']);
    $new_price = floatval($_POST['new_total_price']);
    $new_status = $conn->real_escape_string($_POST['new_status']);
    $new_payment = $conn->real_escape_string($_POST['new_payment_status']);
    
    $conn->query("UPDATE bookings SET total_price='$new_price', status='$new_status', payment_status='$new_payment' WHERE id=$b_id");
    header("Location: booking_details.php");
    exit();
}

// 3. STATS CALCULATION
$today = date('Y-m-d');
$occ_q = $conn->query("SELECT COUNT(*) as occupied FROM bookings WHERE status != 'Cancelled' AND '$today' BETWEEN checkin AND (checkout - INTERVAL 1 DAY)");
$occupied = $occ_q->fetch_assoc()['occupied'] ?? 0;

$rev_q = $conn->query("SELECT SUM(total_price) as revenue FROM bookings WHERE DATE(created_at) = '$today' AND status != 'Cancelled'");
$revenue = $rev_q->fetch_assoc()['revenue'] ?? 0;

$rooms_q = $conn->query("SELECT COUNT(*) as total FROM rooms");
$total_rooms = $rooms_q->fetch_assoc()['total'] ?? 20;
$available = max(0, $total_rooms - $occupied); // Prevent negative

// 4. CALENDAR SETUP
$month = isset($_GET['m']) ? $_GET['m'] : date('m');
$year = isset($_GET['y']) ? $_GET['y'] : date('Y');
$firstDay = date('w', strtotime("$year-$month-01"));
$daysInMonth = date('t', strtotime("$year-$month-01"));
$monthName = date('F Y', strtotime("$year-$month-01"));

// ==========================================
// 5. ADVANCED FILTERING & PAGINATION
// ==========================================
$where = "1=1";

$date_filter = $_GET['date_filter'] ?? '';
$specific_date = $_GET['specific_date'] ?? '';
$status_filter = $_GET['status_filter'] ?? '';
$pay_filter = $_GET['pay_filter'] ?? '';

// Date Logic
if ($date_filter == 'today') {
    $where .= " AND DATE(b.created_at) = '$today'";
} elseif ($date_filter == 'yesterday') {
    $where .= " AND DATE(b.created_at) = DATE_SUB('$today', INTERVAL 1 DAY)";
} elseif ($date_filter == 'tomorrow') {
    $where .= " AND DATE(b.created_at) = DATE_ADD('$today', INTERVAL 1 DAY)";
} elseif ($date_filter == 'staying_today') {
    $where .= " AND '$today' BETWEEN b.checkin AND (b.checkout - INTERVAL 1 DAY)";
} elseif ($date_filter == 'specific' && !empty($specific_date)) {
    $where .= " AND '$specific_date' BETWEEN b.checkin AND (b.checkout - INTERVAL 1 DAY)";
}

// Status Logic
if ($status_filter != '') $where .= " AND b.status = '$status_filter'";
if ($pay_filter != '') $where .= " AND b.payment_status = '$pay_filter'";

// Pagination Logic
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total for pages
$count_query = $conn->query("SELECT COUNT(*) as total FROM bookings b WHERE $where");
$total_records = $count_query->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | GREENSPUN BOOKINGS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --forest-green: #1a3a32; --light-cream: #f8f9fa; }
        body { background-color: var(--light-cream); font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        .sidebar { width: 230px; height: 100vh; background: var(--forest-green); color: white; position: fixed; z-index: 1040; top: 0; left: 0; transition: transform 0.3s ease; border-right: 1px solid rgba(255,255,255,0.1); }
        .nav-link { color: rgba(255,255,255,0.7); margin: 5px 12px; border-radius: 8px; transition: 0.3s; font-size: 0.9rem;}
        .nav-link:hover, .nav-link.active { background: #2d5a4c; color: white; }
        
        .main-content { margin-left: 230px; padding: 40px; width: calc(100% - 230px); transition: margin-left 0.3s ease, width 0.3s ease; min-height: 100vh; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        /* Calendar */
        .calendar-day { height: 90px; vertical-align: top; padding: 10px !important; transition: 0.2s; background: white; width: 14.28%; cursor: pointer; }
        .calendar-day:hover { background: #f1f5f4; transform: scale(1.02); box-shadow: 0 4px 8px rgba(0,0,0,0.1); z-index: 10; position: relative; }
        .day-number { font-weight: 800; font-size: 1.1rem; display: block; margin-bottom: 5px; color: #333; }
        .avail-text { font-size: 0.75rem; font-weight: 700; display: block; }
        
        /* Badges */
        .badge-status { padding: 5px 12px; border-radius: 50px; font-weight: 600; font-size: 0.75rem; }
        .status-Confirmed { background: #d1e7dd; color: #0f5132; }
        .status-Pending { background: #fff3cd; color: #664d03; }
        .status-Cancelled { background: #f8d7da; color: #842029; }
        .status-Paid { background: #cff4fc; color: #055160; }
        .status-Unpaid { background: #e2e3e5; color: #41464b; }

        .filter-bar { background: white; padding: 15px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 20px; }

        /* Mobile Header & Overlay */
        .mobile-header { display: none; background: var(--forest-green); color: white; padding: 15px 20px; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 1030; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1035; backdrop-filter: blur(2px); }

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 15px; }
            .mobile-header { display: flex; }
            .sidebar-overlay.show { display: block; }
            .calendar-day { height: 70px; padding: 5px !important; }
            .day-number { font-size: 0.9rem; }
            .avail-text { font-size: 0.65rem; }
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
            <small class="text-success" style="font-size: 0.65rem; letter-spacing: 2px;">ADMIN PORTAL</small>
        </div>
        
        <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center d-lg-none">
            <span class="fw-bold text-white fs-5">Menu</span>
            <button class="btn btn-link text-white p-0" onclick="toggleSidebar()"><i class="bi bi-x-lg fs-4"></i></button>
        </div>

        <div class="nav flex-column mt-3 flex-grow-1">
            <a href="manage_rooms.php" class="nav-link"><i class="bi bi-door-open me-2"></i> Manage Rooms</a>
            <a href="manage_gallery.php" class="nav-link"><i class="bi bi-images me-2"></i> Manage Gallery</a>
            <a href="booking_details.php" class="nav-link active"><i class="bi bi-calendar3 me-2"></i> Bookings</a>
            <a href="settings.php" class="nav-link"><i class="bi bi-gear me-2"></i> Settings</a>
        </div>
        <div class="p-3 border-top border-secondary text-center">
            <a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <h2 class="fw-bold mb-0">Booking & Availability</h2>
        </div>
        
        <div class="row g-3 g-md-4 mb-4 text-center">
            <div class="col-12 col-md-4">
                <div class="card p-3">
                    <h6 class="text-muted small fw-bold">OCCUPIED TODAY</h6>
                    <h2 class="text-danger fw-bold"><?= $occupied ?></h2>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card p-3">
                    <h6 class="text-muted small fw-bold">AVAILABLE TODAY</h6>
                    <h2 class="text-success fw-bold"><?= $available ?></h2>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="card p-3">
                    <h6 class="text-muted small fw-bold">REVENUE TODAY</h6>
                    <h2 class="text-warning fw-bold fs-4 fs-md-2">₹<?= number_format($revenue) ?></h2>
                </div>
            </div>
        </div>

        <div class="card p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0 fs-6 fs-md-5"><i class="bi bi-calendar-check me-2 text-success"></i>Availability Calendar</h5>
                <div class="btn-group">
                    <a href="?m=<?= date('m', strtotime("-1 month", strtotime("$year-$month-01"))) ?>&y=<?= date('Y', strtotime("-1 month", strtotime("$year-$month-01"))) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-left"></i></a>
                    <span class="btn btn-sm disabled fw-bold text-dark d-none d-sm-inline-block"><?= $monthName ?></span>
                    <a href="?m=<?= date('m', strtotime("+1 month", strtotime("$year-$month-01"))) ?>&y=<?= date('Y', strtotime("+1 month", strtotime("$year-$month-01"))) ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered text-center m-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-2 small">SUN</th><th class="py-2 small">MON</th><th class="py-2 small">TUE</th>
                            <th class="py-2 small">WED</th><th class="py-2 small">THU</th><th class="py-2 small">FRI</th><th class="py-2 small">SAT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        echo "<tr>";
                        for($i=0; $i<$firstDay; $i++) echo "<td class='bg-light opacity-50'></td>";

                        for($day=1; $day<=$daysInMonth; $day++) {
                            $date_str = sprintf("%04d-%02d-%02d", $year, $month, $day);
                            $check_q = $conn->query("SELECT COUNT(*) as booked FROM bookings WHERE status != 'Cancelled' AND '$date_str' BETWEEN checkin AND (checkout - INTERVAL 1 DAY)");
                            $booked = $check_q->fetch_assoc()['booked'] ?? 0;
                            $left = max(0, $total_rooms - $booked);
                            
                            $color = ($left <= 0) ? "text-danger" : "text-success";
                            $bg = ($left <= 0) ? "bg-danger bg-opacity-10" : "";
                            $text = ($left <= 0) ? "Sold Out" : "$left Free";
                            
                            echo "<td class='calendar-day $bg' onclick=\"window.location.href='?date_filter=specific&specific_date=$date_str#bookingTable'\">
                                    <span class='day-number'>$day</span>
                                    <span class='avail-text $color'>$text</span>
                                  </td>";
                            
                            if(($day + $firstDay) % 7 == 0) echo "</tr><tr>";
                        }
                        echo "</tr>";
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="filter-bar" id="bookingTable">
            <form method="GET" action="booking_details.php#bookingTable" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="small text-muted fw-bold">Date Filter</label>
                    <select name="date_filter" class="form-select form-select-sm" onchange="toggleSpecificDate(this.value)">
                        <option value="">All Time</option>
                        <option value="today" <?= $date_filter=='today'?'selected':'' ?>>Booked Today</option>
                        <option value="yesterday" <?= $date_filter=='yesterday'?'selected':'' ?>>Booked Yesterday</option>
                        <option value="tomorrow" <?= $date_filter=='tomorrow'?'selected':'' ?>>Booked Tomorrow</option>
                        <option value="staying_today" <?= $date_filter=='staying_today'?'selected':'' ?>>Guests Staying Today</option>
                        <option value="specific" <?= $date_filter=='specific'?'selected':'' ?>>Specific Date...</option>
                    </select>
                </div>
                <div class="col-12 col-md-2" id="specificDateDiv" style="display: <?= $date_filter=='specific'?'block':'none' ?>;">
                    <label class="small text-muted fw-bold">Select Date</label>
                    <input type="date" name="specific_date" class="form-control form-select-sm" value="<?= $specific_date ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="small text-muted fw-bold">Booking Status</label>
                    <select name="status_filter" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="Confirmed" <?= $status_filter=='Confirmed'?'selected':'' ?>>Confirmed</option>
                        <option value="Pending" <?= $status_filter=='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Cancelled" <?= $status_filter=='Cancelled'?'selected':'' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="small text-muted fw-bold">Payment Status</label>
                    <select name="pay_filter" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="Paid" <?= $pay_filter=='Paid'?'selected':'' ?>>Paid</option>
                        <option value="Unpaid" <?= $pay_filter=='Unpaid'?'selected':'' ?>>Unpaid</option>
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <button type="submit" class="btn btn-dark btn-sm w-100 fw-bold"><i class="bi bi-funnel"></i> Filter</button>
                </div>
                <div class="col-4 col-md-1">
                    <a href="booking_details.php" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle"></i> Clear</a>
                </div>
            </form>
        </div>

        <div class="card p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0 fs-6 fs-md-5"><i class="bi bi-list-task me-2 text-primary"></i>Booking List (<?= $total_records ?> found)</h5>
                <span class="badge bg-light text-dark border">Pricing: Per Head</span>
            </div>
            
            <div class="table-responsive">
                <table class="table align-middle text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th>Guest / ID</th>
                            <th>Room Details</th>
                            <th>Stay Dates</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q = $conn->query("SELECT b.*, r.room_name FROM bookings b LEFT JOIN rooms r ON b.room_id = r.id WHERE $where ORDER BY b.id DESC LIMIT $limit OFFSET $offset");
                        
                        if($q->num_rows > 0):
                            while($row = $q->fetch_assoc()):
                                $a = isset($row['adults']) ? $row['adults'] : 1;
                                $c = isset($row['children']) ? $row['children'] : 0;
                                $i = isset($row['infants']) ? $row['infants'] : 0;
                                
                                // Fetch the guest list for this specific booking
                                $b_id = $row['id'];
                                $guests_q = $conn->query("SELECT * FROM booking_guests WHERE booking_id = $b_id");
                                $guest_list = [];
                                while($g = $guests_q->fetch_assoc()) {
                                    $guest_list[] = $g;
                                }
                                $row['guest_list'] = $guest_list; // Attach guest list to JSON

                                $modalData = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['name']) ?></div>
                                <small class="text-muted">#BK-<?= $row['id'] ?> | <?= htmlspecialchars($row['email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($row['room_name'] ?? 'N/A') ?></div>
                                <small class="text-muted"><i class="bi bi-person-fill"></i> <?= $a ?>A | <?= $c ?>C | <?= $i ?>I</small>
                            </td>
                            <td>
                                <div class="small fw-bold"><?= date('d M', strtotime($row['checkin'])) ?> <i class="bi bi-arrow-right mx-1"></i> <?= date('d M', strtotime($row['checkout'])) ?></div>
                            </td>
                            <td>
                                <div class="mb-1"><span class="badge-status status-<?= $row['status'] ?>"><?= $row['status'] ?></span></div>
                                <small><span class="badge-status status-<?= $row['payment_status'] ?>"><i class="bi bi-credit-card me-1"></i><?= $row['payment_status'] ?></span></small>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary fw-bold" onclick='openModal(<?= $modalData ?>)' title="View Details"><i class="bi bi-eye"></i> View</button>
                                    <button class="btn btn-sm btn-outline-warning fw-bold text-dark" onclick='openEditModal(<?= $modalData ?>)' title="Edit Price & Status"><i class="bi bi-pencil-square"></i> Edit</button>
                                </div>
                                
                                <div class="dropdown d-inline-block ms-1">
                                    <button class="btn btn-light btn-sm border" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                        <li><a class="dropdown-item py-2 text-danger" href="booking_details.php?action=cancel&id=<?= $row['id'] ?>" onclick="return confirm('Cancel this stay?')"><i class="bi bi-x-circle me-2"></i> Cancel Stay</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No bookings found for this filter.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if($total_pages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center pagination-sm">
                    <?php 
                    $url = "?date_filter=$date_filter&specific_date=$specific_date&status_filter=$status_filter&pay_filter=$pay_filter&page="; 
                    ?>
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $url.($page-1) ?>#bookingTable">Prev</a>
                    </li>
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $url.$i ?>#bookingTable"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $url.($page+1) ?>#bookingTable">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg"> <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-dark text-white" style="border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title"><i class="bi bi-ticket-detailed me-2"></i>Booking #<span id="m_id"></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row mb-3">
                        <div class="col-6">
                            <small class="text-muted d-block fw-bold">Lead Guest</small>
                            <span class="fs-6 fs-md-5 fw-bold text-dark" id="m_name"></span>
                        </div>
                        <div class="col-6 text-end">
                            <small class="text-muted d-block fw-bold">Total Bill</small>
                            <span class="fs-6 fs-md-5 fw-bold text-success">₹<span id="m_price"></span></span>
                        </div>
                    </div>
                    
                    <div class="bg-light p-3 rounded-3 mb-3 border">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block mb-1">Check-In</small>
                                <strong id="m_in" class="small"></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block mb-1">Check-Out</small>
                                <strong id="m_out" class="small"></strong>
                            </div>
                        </div>
                    </div>

                    <table class="table table-borderless table-sm mb-0 small">
                        <tr><td class="text-muted w-50">Email Address</td><td class="fw-bold text-end text-break" id="m_email"></td></tr>
                        <tr><td class="text-muted">Room Selected</td><td class="fw-bold text-end" id="m_room"></td></tr>
                        <tr><td class="text-muted">Total Counts</td><td class="fw-bold text-end" id="m_guests"></td></tr>
                        <tr><td class="text-muted">Booking Status</td><td class="fw-bold text-end" id="m_status"></td></tr>
                        <tr><td class="text-muted">Payment Status</td><td class="fw-bold text-end" id="m_pay"></td></tr>
                        <tr><td class="text-muted border-top pt-2">Govt ID Number</td><td class="fw-bold text-end border-top pt-2" id="m_govt_id"></td></tr>
                        <tr><td class="text-muted">Govt ID Document</td><td class="text-end" id="m_govt_doc"></td></tr>
                    </table>

                    <h6 class="fw-bold mt-4 mb-2 border-bottom pb-2 text-dark"><i class="bi bi-people-fill text-success me-2"></i>Guest Roster</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 text-center align-middle" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-muted">Type</th>
                                    <th class="text-muted text-start">Full Name</th>
                                    <th class="text-muted">Age</th>
                                    <th class="text-muted">Gender</th>
                                </tr>
                            </thead>
                            <tbody id="m_guest_roster">
                                </tbody>
                        </table>
                    </div>

                </div>
                <div class="modal-footer border-0 pb-4 pt-0 justify-content-center">
                    <button type="button" class="btn btn-secondary px-4 px-md-5 rounded-pill" data-bs-dismiss="modal">Close Window</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-warning" style="border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2"></i>Edit Booking #<span id="e_id_display"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="booking_details.php">
                    <div class="modal-body p-4">
                        <input type="hidden" name="edit_booking_id" id="e_id_input">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Update Total Price (₹)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-secondary">₹</span>
                                <input type="number" step="0.01" name="new_total_price" id="e_price_input" class="form-control border-secondary" required>
                            </div>
                            <small class="text-muted d-block mt-1"><i class="bi bi-info-circle me-1"></i> Since pricing is per head, use this to manually adjust the final bill if needed.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Booking Status</label>
                            <select name="new_status" id="e_status_input" class="form-select border-secondary">
                                <option value="Pending">Pending</option>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Payment Status</label>
                            <select name="new_payment_status" id="e_pay_input" class="form-select border-secondary">
                                <option value="Unpaid">Unpaid</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pb-4 pt-0">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm">Save Changes</button>
                    </div>
                </form>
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

        function toggleSpecificDate(val) {
            document.getElementById('specificDateDiv').style.display = (val === 'specific') ? 'block' : 'none';
        }

        // --- UPDATED: View Modal Logic ---
        function openModal(data) {
            document.getElementById('m_id').innerText = data.id;
            document.getElementById('m_name').innerText = data.name;
            document.getElementById('m_price').innerText = Number(data.total_price).toLocaleString('en-IN');
            document.getElementById('m_email').innerText = data.email;
            document.getElementById('m_in').innerText = data.checkin;
            document.getElementById('m_out').innerText = data.checkout;
            document.getElementById('m_room').innerText = data.room_name || "Room Deleted";
            document.getElementById('m_status').innerText = data.status;
            document.getElementById('m_pay').innerText = data.payment_status;
            
            document.getElementById('m_guests').innerHTML = `${data.adults || 1} Adults, ${data.children || 0} Children, ${data.infants || 0} Infants`;

            // Display Govt ID Info
            document.getElementById('m_govt_id').innerText = data.govt_id_number || 'Not Provided';
            
            let docHtml = '<span class="text-muted">No File</span>';
            if (data.govt_id_file) {
                docHtml = `<a href="../uploads/${data.govt_id_file}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold"><i class="bi bi-file-earmark-text me-1"></i> View ID</a>`;
            }
            document.getElementById('m_govt_doc').innerHTML = docHtml;

            // Generate Guest Roster Table
            let rosterHtml = '';
            if (data.guest_list && data.guest_list.length > 0) {
                data.guest_list.forEach(g => {
                    let badgeClass = (g.guest_type === 'Adult') ? 'bg-success' : 'bg-warning text-dark';
                    rosterHtml += `<tr>
                        <td><span class="badge ${badgeClass}">${g.guest_type}</span></td>
                        <td class="fw-bold text-start text-dark">${g.name}</td>
                        <td>${g.age}</td>
                        <td>${g.gender}</td>
                    </tr>`;
                });
            } else {
                rosterHtml = '<tr><td colspan="4" class="text-center text-muted py-3">No individual guest details provided.</td></tr>';
            }
            document.getElementById('m_guest_roster').innerHTML = rosterHtml;

            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        }

        // --- Edit Modal Logic ---
        function openEditModal(data) {
            document.getElementById('e_id_display').innerText = data.id;
            document.getElementById('e_id_input').value = data.id;
            document.getElementById('e_price_input').value = data.total_price;
            document.getElementById('e_status_input').value = data.status;
            document.getElementById('e_pay_input').value = data.payment_status;

            new bootstrap.Modal(document.getElementById('editModal')).show();
        }
    </script>
</body>
</html>
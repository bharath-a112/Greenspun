<?php 
session_start();
include "db.php";
include "header.php"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Nearby | GREENSPUN</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        /* Greenspun Brand Colors */
        :root { 
            --brand-green: #1a4a38; 
            --brand-light-green: #2e8b57;
            --brand-orange: #e67e22; 
            --brand-light-orange: #fdf3e9;
            --bg-cream: #faf9f6;
        }
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-cream); color: #2d3436; padding-bottom: 80px; }
        
        /* Brand Hero Section */
        .brand-hero { background: linear-gradient(135deg, var(--brand-green) 0%, #113326 100%); padding: 100px 20px 80px; text-align: center; border-radius: 0 0 60px 60px; margin-bottom: 60px; box-shadow: 0 10px 30px rgba(26, 74, 56, 0.2); position: relative; overflow: hidden; }
        .hero-title { font-weight: 800; color: white; font-size: 3rem; margin-bottom: 15px; }
        .hero-title span { color: var(--brand-orange); } /* Orange highlight */
        .hero-subtitle { color: #e8f5e9; font-size: 1.1rem; max-width: 600px; margin: 0 auto; line-height: 1.6; }
        
        /* Organic "Leaf" Cards */
        .nature-card { background: white; border-radius: 24px; padding: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.04); transition: all 0.4s ease; border: 1px solid rgba(46, 139, 87, 0.1); cursor: pointer; height: 100%; display: flex; flex-direction: column; }
        .nature-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(230, 126, 34, 0.15); border-color: var(--brand-orange); }
        
        /* Special Organic Image Shape */
        .nature-img-wrapper { overflow: hidden; border-radius: 40px 10px 40px 10px; /* Looks like a leaf */ margin-bottom: 20px; height: 260px; position: relative; }
        .nature-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
        .nature-card:hover .nature-img { transform: scale(1.08); }
        
        .card-body-nature { padding: 0 10px 10px; flex-grow: 1; display: flex; flex-direction: column; }
        .place-title { font-weight: 800; color: var(--brand-green); font-size: 1.4rem; margin-bottom: 10px; transition: color 0.3s; }
        .nature-card:hover .place-title { color: var(--brand-orange); }
        
        .place-desc { color: #636e72; font-size: 0.95rem; line-height: 1.6; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 20px; }
        
        /* Brand Tags */
        .tag-container { margin-top: auto; display: flex; gap: 10px; flex-wrap: wrap; }
        .brand-tag { padding: 8px 14px; border-radius: 12px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .tag-dist { background: #e8f5e9; color: var(--brand-light-green); }
        .tag-season { background: var(--brand-light-orange); color: var(--brand-orange); }

        /* Modal Styling */
        .modal-content { border-radius: 30px; border: none; overflow: hidden; box-shadow: 0 25px 50px rgba(26, 74, 56, 0.2); }
        .modal-hero-img { width: 100%; height: 350px; object-fit: cover; border-radius: 0 0 40px 10px; }
        
        .btn-directions { background: var(--brand-orange); color: white; font-weight: 800; border-radius: 14px; padding: 14px 28px; transition: 0.3s; border: none; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; font-size: 0.9rem; }
        .btn-directions:hover { background: #d35400; color: white; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(230, 126, 34, 0.4); }
    </style>
</head>
<body>

    <div class="brand-hero">
        <h1 class="hero-title">Explore <span>Coorg</span></h1>
        <p class="hero-subtitle">Venture out and discover the breathtaking landscapes, misty waterfalls, and rich culture that make our home so unforgettable.</p>
    </div>

    <div class="container">
        <div class="row g-4">
            <?php
            $query = "SELECT * FROM gallery WHERE category = 'nearby' ORDER BY id DESC";
            $places = $conn->query($query);
            
            if($places && $places->num_rows > 0):
                while($p = $places->fetch_assoc()):
                    $img_path = (strpos($p['image_path'], 'http') !== false) ? $p['image_path'] : "uploads/" . $p['image_path'];
                    $title = htmlspecialchars($p['title']);
                    $desc = htmlspecialchars($p['description'] ?? 'A beautiful local spot highly recommended by our staff.');
                    $dist = !empty($p['distance_km']) ? htmlspecialchars($p['distance_km']) : "Nearby";
                    $season = !empty($p['peak_season']) ? htmlspecialchars($p['peak_season']) : "Year-round";
                    
                    $maps_url = "https://www.google.com/maps/search/?api=1&query=" . urlencode($title . " Coorg");
                    
                    $modalData = htmlspecialchars(json_encode([
                        'title' => $title,
                        'image' => $img_path,
                        'desc' => $desc,
                        'dist' => $dist,
                        'season' => $season,
                        'maps_link' => $maps_url
                    ]), ENT_QUOTES, 'UTF-8');
            ?>
            
            <div class="col-lg-4 col-md-6">
                <div class="nature-card" onclick='openBrandModal(<?= $modalData ?>)'>
                    <div class="nature-img-wrapper">
                        <img src="<?= $img_path ?>" class="nature-img" onerror="this.src='images/logo.png';">
                    </div>
                    <div class="card-body-nature">
                        <h3 class="place-title"><?= $title ?></h3>
                        <p class="place-desc"><?= $desc ?></p>
                        
                        <div class="tag-container">
                            <span class="brand-tag tag-dist"><i class="bi bi-geo-alt-fill"></i> <?= $dist ?></span>
                            <span class="brand-tag tag-season"><i class="bi bi-sun-fill"></i> <?= $season ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php endwhile; else: ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-tree-fill display-1 mb-3 d-block" style="color: var(--brand-light-green);"></i>
                    <h3 class="fw-bold" style="color: var(--brand-green);">Mapping out the best trails...</h3>
                    <p class="text-muted">Our local guides are preparing the ultimate exploration list for you.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="brandModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <button type="button" class="btn-close position-absolute top-0 end-0 m-4 bg-white rounded-circle p-2 shadow-sm" data-bs-dismiss="modal" style="z-index: 10;"></button>
                
                <img src="" id="m_img" class="modal-hero-img">
                
                <div class="p-4 p-md-5 bg-white">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                        <div>
                            <h6 class="fw-bold tracking-widest mb-1 text-uppercase small" style="color: var(--brand-orange);"><i class="bi bi-stars me-1"></i> Greenspun Pick</h6>
                            <h2 class="fw-bold mb-0" id="m_title" style="color: var(--brand-green);"></h2>
                        </div>
                        <a href="#" id="m_maps" target="_blank" class="btn-directions">
                            <i class="bi bi-cursor-fill"></i> Get Directions
                        </a>
                    </div>
                    
                    <div class="d-flex flex-wrap gap-3 mb-4 pb-4 border-bottom">
                        <span class="brand-tag tag-dist fs-6"><i class="bi bi-signpost-split-fill"></i> <span id="m_dist"></span> from Resort</span>
                        <span class="brand-tag tag-season fs-6"><i class="bi bi-calendar-heart-fill"></i> Best Time: <span id="m_season"></span></span>
                    </div>

                    <h5 class="fw-bold mb-3" style="color: var(--brand-green);">The Experience</h5>
                    <p class="text-muted fs-6 mb-0" id="m_desc" style="line-height: 1.8;"></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function openBrandModal(data) {
            document.getElementById('m_img').src = data.image;
            document.getElementById('m_title').innerText = data.title;
            document.getElementById('m_desc').innerText = data.desc;
            document.getElementById('m_dist').innerText = data.dist;
            document.getElementById('m_season').innerText = data.season;
            document.getElementById('m_maps').href = data.maps_link;
            
            new bootstrap.Modal(document.getElementById('brandModal')).show();
        }
    </script>
</body>
</html>
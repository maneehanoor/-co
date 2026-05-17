<?php
$host = "localhost"; $user = "root"; $pass = ""; $db = "event_db";
$conn = new mysqli($host, $user, $pass, $db);

$message = ""; $current_view = "step1"; $user_phone = ""; $ticket_data = null;

// Live Event Image Load Karna
$settings_res = $conn->query("SELECT event_image FROM settings WHERE id=1");
$settings = $settings_res->fetch_assoc();
$event_poster = $settings['event_image'] ?? '';

// 1. ONLINE REGISTRATION FROM CUSTOMER
if (isset($_POST['submit_registration'])) {
    $name = $conn->real_escape_string($_POST['fullname']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $members = (int)$_POST['members'];
    $total_amount = $members * 50; 
    
    $check = $conn->query("SELECT * FROM bookings WHERE phone='$phone'");
    if ($check->num_rows > 0) {
        $message = "❌ This phone number is already registered.";
    } else {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        $filename = time() . "_" . basename($_FILES["screenshot"]["name"]);
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
            $conn->query("INSERT INTO bookings (serial_no, name, phone, members, total_amount, screenshot, booking_type, status) VALUES ('', '$name', '$phone', $members, $total_amount, '$target_file', 'online', 'pending')");
            $inserted_id = $conn->insert_id;
            $generated_serial = "EVT-2026-" . $inserted_id;
            $conn->query("UPDATE bookings SET serial_no='$generated_serial' WHERE id=$inserted_id");
            
            $message = "✅ Registration submitted! Please wait for Admin approval.";
            $user_phone = $phone; $current_view = "pending";
        } else { $message = "❌ Screenshot upload failed."; }
    }
}

// 2. CHECK TICKET STATUS
if (isset($_POST['check_status'])) {
    $phone = $conn->real_escape_string($_POST['phone']);
    $result = $conn->query("SELECT * FROM bookings WHERE phone='$phone'");
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc(); $user_phone = $phone;
        if ($row['status'] == 'pending') {
            $current_view = "pending";
            $message = "⏳ Admin is currently verifying your payment. Please refresh.";
        } else {
            $current_view = "ticket"; $ticket_data = $row;
        }
    } else { $message = "❌ No record found for this phone number."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Metra & Co. — Chand Raat Meena Bazar</title>
    <style>
        :root { 
            --maroon: #5c0612; 
            --dark-maroon: #380209; 
            --accent: #d4af37; 
            --light-gold: #f5e4a3;
            --text-dark: #221113; 
            --text-light: #ffffff; 
            --bg-light: #fdfbf7;
        }
        
        body { 
            background: var(--bg-light); 
            color: var(--text-dark); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; padding: 0;
            line-height: 1.7;
        }

        /* --- HEAVY MULTI-PAGE CONTROLLER HEADER --- */
        header { 
            background: linear-gradient(135deg, var(--dark-maroon), var(--maroon)); 
            color: var(--text-light); 
            padding: 40px 20px; 
            text-align: center; 
            border-bottom: 5px solid var(--accent);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        header h1 { margin: 0; font-size: 42px; font-weight: 800; color: var(--accent); letter-spacing: 2px; }
        header p { margin: 10px 0 0 0; font-size: 16px; color: var(--light-gold); text-transform: uppercase; letter-spacing: 3px; }

        /* --- STICKY NAVIGATION TABS --- */
        nav { 
            background: var(--dark-maroon); 
            position: sticky; top: 0; z-index: 1000; 
            display: flex; justify-content: center; 
            flex-wrap: wrap; border-bottom: 2px solid var(--accent);
        }
        nav button { 
            background: transparent; border: none; color: var(--text-light); 
            padding: 16px 22px; font-size: 14px; font-weight: bold; 
            cursor: pointer; transition: all 0.3s ease; text-transform: uppercase; letter-spacing: 1px;
        }
        nav button:hover, nav button.active { 
            background: var(--maroon); color: var(--accent); border-bottom: 3px solid var(--accent); 
        }

        /* --- CENTRALIZED BOX LAYOUT --- */
        .wrapper { max-width: 1100px; margin: 30px auto; padding: 0 20px; box-sizing: border-box; }
        
        .main-banner { width: 100%; border-radius: 12px; overflow: hidden; box-shadow: 0 8px 25px rgba(0,0,0,0.1); margin-bottom: 35px; border: 2px solid var(--accent); }
        .main-banner img { width: 100%; height: auto; max-height: 450px; object-fit: cover; display: block; }

        /* --- STRUCTURAL PAGES --- */
        .page-content { display: none; background: #ffffff; border-radius: 14px; padding: 45px; box-shadow: 0 5px 25px rgba(0,0,0,0.05); margin-bottom: 40px; border-top: 4px solid var(--maroon); }
        .page-content.active { display: block; animation: tabEffect 0.4s ease-in-out; }
        
        @keyframes tabEffect { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

        h2 { color: var(--maroon); font-size: 30px; border-bottom: 2px solid #f0e6e8; padding-bottom: 12px; margin-top: 0; margin-bottom: 25px; }
        h3 { color: var(--dark-maroon); font-size: 22px; margin-top: 30px; }
        p { font-size: 16px; color: #443335; text-align: justify; }

        /* --- GRID AND CONTENT BLOCKS --- */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 25px; }
        @media(max-width: 768px) { .grid-2 { grid-template-columns: 1fr; gap: 20px; } }

        .feature-box { background: #fffcf2; border-left: 5px solid var(--accent); padding: 25px; border-radius: 8px; box-shadow: 0 3px 15px rgba(0,0,0,0.02); }
        .policy-card { background: #faf5f6; border-top: 4px solid var(--maroon); padding: 25px; border-radius: 8px; }
        
        ul { padding-left: 20px; }
        ul li { margin-bottom: 12px; font-size: 15.5px; color: #443335; }

        /* --- STALL INVENTORY SPECIFICATION TABLE --- */
        .data-table { width: 100%; border-collapse: collapse; margin: 30px 0; font-size: 16px; }
        .data-table th, .data-table td { padding: 16px 20px; border: 1px solid #eadee0; text-align: left; }
        .data-table th { background-color: var(--maroon); color: var(--text-light); font-weight: 600; letter-spacing: 0.5px; }
        .data-table tr:nth-child(even) { background-color: #faf6f6; }

        /* --- DYNAMIC FORM STYLING --- */
        .portal-container { max-width: 550px; margin: 0 auto; background: #ffffff; }
        .alert { background: rgba(92,6,18,0.08); border: 1px solid var(--maroon); color: var(--maroon); padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 25px; font-weight: 600; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: var(--dark-maroon); font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; }
        input, select { width: 100%; padding: 14px; border-radius: 8px; border: 1px solid #d0c0c2; background: #fff; color: #000; box-sizing: border-box; font-size: 15px; transition: all 0.3s; }
        input:focus, select:focus { border-color: var(--maroon); outline: none; box-shadow: 0 0 8px rgba(92,6,18,0.15); }
        
        .dynamic-price-box { background: rgba(92,6,18,0.05); border: 2px dashed var(--maroon); padding: 18px; border-radius: 8px; text-align: center; margin: 20px 0; font-size: 18px; color: var(--maroon); font-weight: bold; }
        .dynamic-price-box span { font-size: 26px; font-weight: 900; color: var(--maroon); }
        
        .btn { width: 100%; background: linear-gradient(135deg, var(--maroon), var(--dark-maroon)); color: var(--text-light); border: none; padding: 15px; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 15px; font-size: 16px; text-transform: uppercase; letter-spacing: 1px; transition: opacity 0.2s; text-decoration: none; display: block; text-align: center; box-sizing: border-box; }
        .btn:hover { opacity: 0.95; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }

        /* --- LIVE PASS VIEW --- */
        .ticket-box { border: 3px dashed var(--accent); padding: 35px; border-radius: 16px; text-align: center; background: var(--dark-maroon); color: var(--text-light); max-width: 450px; margin: 0 auto; box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .ticket-box h3 { color: var(--accent); margin: 0 0 5px 0; letter-spacing: 2px; font-size: 24px; font-weight: 800; }
        .serial { font-size: 24px; font-weight: bold; color: var(--accent); letter-spacing: 1.5px; margin: 15px 0; border-bottom: 1px dashed rgba(255,255,255,0.2); padding-bottom: 15px; }
        .qr-code { background: #fff; padding: 12px; display: inline-block; border-radius: 10px; margin: 20px 0; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        .ticket-details { text-align: left; margin-top: 20px; background: rgba(0,0,0,0.2); padding: 15px; border-radius: 8px; }
        .ticket-details p { margin: 8px 0; font-size: 15px; color: #fff; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 6px; }

        footer { background: var(--dark-maroon); color: var(--light-gold); text-align: center; padding: 30px 20px; margin-top: 50px; border-top: 4px solid var(--accent); font-size: 14px; font-weight: 500; letter-spacing: 0.5px; }
    </style>
    <script>
        // PAGE TAB SWITCHER SYSTEM
        function openPage(pageId) {
            var pages = document.getElementsByClassName('page-content');
            for (var i = 0; i < pages.length; i++) {
                pages[i].classList.remove('active');
            }
            var links = document.getElementsByClassName('tab-btn');
            for (var i = 0; i < links.length; i++) {
                links[i].classList.remove('active');
            }
            document.getElementById(pageId).classList.add('active');
            
            // Check if event exists to prevent error on automatic calls
            if(window.event && window.event.currentTarget) {
                window.event.currentTarget.classList.add('active');
            } else {
                // Fallback highlighting for form page on status check
                var tabs = document.getElementsByClassName('tab-btn');
                tabs[3].classList.add('active');
            }
            
            // Layout Viewport Adjuster
            window.scrollTo({top: 380, behavior: 'smooth'});
        }

        // Live Dynamic Price Calculation
        function calculateTotal() {
            var count = document.getElementById('members_count').value;
            var total = count * 50;
            document.getElementById('display_amount').innerText = total;
        }

        // Auto redirect to form tab if view changes via postback
        window.onload = function() {
            <?php if($current_view == 'pending' || $current_view == 'ticket'): ?>
                openPage('portal-form-page');
            <?php endif; ?>
        };
    </script>
</head>
<body>

    <!-- BRAND TOP SECTION -->
    <header>
        <h1>METRA & CO.</h1>
        <p>Grand Chand Raat Meena Bazar Festival — 2026</p>
    </header>

    <!-- 5 STICKY NAVIGATION TABS -->
    <nav>
        <button class="tab-btn active" onclick="openPage('about-page')">About Metra & Co</button>
        <button class="tab-btn" onclick="openPage('highlights-page')">Festival Highlights</button>
        <button class="tab-btn" onclick="openPage('stalls-info-page')">Stall Details</button>
        <button class="tab-btn" onclick="openPage('portal-form-page')">Gate Entry Tickets</button>
    </nav>

    <div class="wrapper">
        
        <!-- DYNAMIC EVENT BANNER DISPLAY -->
        <div class="main-banner">
            <img src="<?php echo $event_poster; ?>" alt="Metra & Co. Chand Raat Meena Bazar">
        </div>

        <?php if(!empty($message)): ?><div class="alert"><?php echo $message; ?></div><?php endif; ?>

        <!-- ================= PAGE 1: ABOUT METRA & CO ================= -->
        <section id="about-page" class="page-content active">
            <h2>About Metra & Co. Workshops</h2>
            <div class="grid-2">
                <div>
                    <h3>Our Professional Legacy</h3>
                    <p>Metra & Co. is a premier event architecture and creative management collective, renowned for orchestrating upscale family festivals, specialized craft workshops, and corporate cultural exhibitions. Our brand stands for structural perfection, premium hospitality, and the revival of authentic communal festivities.</p>
                    <p>This Eid season, we are proud to introduce our signature execution: the Chand Raat Meena Bazar. This festival serves as an elite physical gateway for families to gather, celebrate, and indulge in premium shopping and cultural leisure under a single grand pavilion.</p>
                </div>
                <div>
                    <h3>The Strategic Workshop Vision</h3>
                    <p>Through our platform, Metra & Co. bridges the gap between home-based upscale brands and thousands of targeted premium consumers. We believe in crafting ecosystems that are visually stunning, structured, and completely reliable for families who want to experience the traditional magic of Chand Raat without dealing with public security hassles.</p>
                </div>
            </div>
            <div class="feature-box" style="margin-top: 35px;">
                <h4 style="margin-top:0; color:var(--maroon); font-size:18px;">✨ Statement of Premium Quality</h4>
                <p style="margin:0;">"Metra & Co. does not host basic markets. We curate structural lifestyle experiences. From aesthetic lighting arrangements to deep-layered protection barriers, everything is designed to match the highest professional standards of entertainment."</p>
            </div>
        </section>


        <!-- ================= PAGE 2: FESTIVAL HIGHLIGHTS ================= -->
        <section id="highlights-page" class="page-content">
            <h2>Festival Highlights & Strict Safe Environment</h2>
            <p>The Metra & Co. Chand Raat Meena Bazar is strategically planned to offer separate dedicated zones for boutique apparel shopping, fast-track mehndi counters, and dynamic culinary hubs. We offer a high-vibe family space filled with absolute enjoyment.</p>
            
            <div class="grid-2">
                <div class="policy-card">
                    <h3 style="margin-top:0; color:var(--maroon);">🎉 Premium Attractions</h3>
                    <ul>
                        <li><b>Boutique Apparel Hubs:</b> Exclusive unstitched luxury lawn, premium pret collections, and traditional hand-crafted footwear.</li>
                        <li><b>Artisan Mehndi Pavilions:</b> Specialized bridal and fast-track traditional henna application stations with comfortable lounges.</li>
                        <li><b>Gourmet Food Courts:</b> Premium multi-cuisine setups offering completely hygienic traditional Eid treats, ice creams, and dynamic food live-stations.</li>
                        <li><b>Kids Entertainment Zone:</b> Separated supervised safe spaces with dynamic games and art activities for young children.</li>
                    </ul>
                </div>
                
                <div class="policy-card" style="border-top-color: var(--accent);">
                    <h3 style="margin-top:0; color:var(--maroon);">🔒 Strict Safe Space Policy</h3>
                    <ul>
                        <li><b>Strictly Family & Females Only:</b> Entry is entirely restricted to females, children, and married couples or family groups.</li>
                        <li><b>Males Entry Framework:</b> Solo or unaccompanied males are strictly **NOT ALLOWED** under any circumstances to preserve complete comfort and security.</li>
                        <li><b>Professional Security Squads:</b> Internal Rapid Response teams alongside dedicated female security staff patrolling the entire pavilion.</li>
                        <li><b>Electronic Surveillance:</b> The venue features continuous 360-degree high-definition CCTV security recording loops.</li>
                    </ul>
                </div>
            </div>
        </section>


        <!-- ================= PAGE 3: STALL BOOKING DETAILS ================= -->
        <section id="stalls-info-page" class="page-content">
            <h2>Commercial Allotments & Vendor Registrations</h2>
            <p>Maximize your brand visibility and skyrocket your sales revenue this Eid! Showcase your premium inventory to thousands of walk-in luxury family shoppers at the Metra & Co. platform. We take care of all structural setups so you can focus strictly on your customers.</p>
            
            <h3>Stall Allocation Logistics & Infrastructure</h3>
            <p>Every commercial plot reservation is reinforced with professional amenities built into the standard pricing structure, eliminating hidden material setup costs for your team.</p>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Allotment Feature</th>
                        <th>Standard Included Provision Specs</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><b>Flat Reservation Pricing</b></td>
                        <td><b style="color: var(--maroon);">Rs. 5,000/- (Flat Rate for Complete Event Duration)</b></td>
                    </tr>
                    <tr>
                        <td><b>Display Inventory Counter</b></td>
                        <td>1 Large Solid Display Table (Standard 6x3 structural sizing)</td>
                    </tr>
                    <tr>
                        <td><b>Seating Infrastructure</b></td>
                        <td>2 Premium High-Back Comfort Chairs for vendor staff operations</td>
                    </tr>
                    <tr>
                        <td><b>Electrical Grid Connection</b></td>
                        <td>1 High-Lumen Internal Spotlight focus connection + Dedicated multi-plug extension source</td>
                    </tr>
                    <tr>
                        <td><b>Front Canvas Branding</b></td>
                        <td>Reserved overhead canopy border space for custom enterprise banner labeling</td>
                    </tr>
                </tbody>
            </table>

            <div class="feature-box" style="background: #fff5f6; border-left-color: var(--maroon);">
                <h4 style="margin-top:0; color:var(--maroon);">📢 How to Secure Your Stall Plot:</h4>
                <p style="margin:0; font-size:15px;">Vendor slots are highly limited and distributed strictly on a first-come, first-served framework. To book your commercial plot, kindly contact the Metra & Co. Registration Desk directly on WhatsApp at <b>0300-1234567</b>. Provide your brand portfolio details and process the flat Rs. 5,000 fee clear routing receipt.</p>
            </div>
        </section>


        <!-- ================= PAGE 4: GATE TICKETS INTEGRATION ================= -->
        <section id="portal-form-page" class="page-content">
            <h2>Digital Gate Pass Terminal</h2>
            
            <?php if($current_view == "step1"): ?>
                <p>Avoid massive physical registration queues at the gatehouse counters! Pre-book your family digital gate entrance pass immediately. **Entry Processing Fee is Rs. 50 Per Person.** Children under the age of 3 enter free.</p>
                
                <div class="portal-container">
                    <form action="" method="POST" enctype="multipart/form-data" style="margin-top:25px;">
                        <div class="form-group">
                            <label>Lead Family Member Name</label>
                            <input type="text" name="fullname" placeholder="Enter your full name" required>
                        </div>
                        <div class="form-group">
                            <label>Active WhatsApp Number (For Pass Delivery)</label>
                            <input type="text" name="phone" placeholder="e.g. 03001234567" required>
                        </div>
                        <div class="form-group">
                            <label>Total Family Members Attending</label>
                            <select name="members" id="members_count" onchange="calculateTotal()" required>
                                <option value="1">1 Person (Rs. 50)</option>
                                <option value="2">2 Persons (Rs. 100)</option>
                                <option value="3">3 Persons (Rs. 150)</option>
                                <option value="4">4 Persons (Rs. 200)</option>
                                <option value="5">5 Persons (Rs. 250)</option>
                            </select>
                        </div>

                        <div class="dynamic-price-box">
                            Total Payable Amount: <b>Rs. <span id="display_amount">50</span></b>
                        </div>

                        <div style="background: #faf5f6; border: 1px solid #eccbc8; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; text-align: center;">
                            📲 Please transfer exactly the calculated amount to our official agent routing:<br>
                            <b style="color: var(--maroon); font-size: 17px; display: block; margin-top: 6px;">0300-1234567 (Metra Gateway) — Easypaisa</b>
                        </div>

                        <div class="form-group">
                            <label>Upload Payment Transfer Screenshot Proof</label>
                            <input type="file" name="screenshot" accept="image/*" required>
                        </div>

                        <button type="submit" name="submit_registration" class="btn">Secure Digital Pass</button>
                    </form>

                    <div style="text-align:center; margin: 30px 0; color:#b0a0a2; font-weight:bold; letter-spacing:1px;">OR TRACK EXISTENT REQUEST</div>
                    
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Enter Registered Mobile Number</label>
                            <input type="text" name="phone" placeholder="e.g. 03001234567" required>
                        </div>
                        <button type="submit" name="check_status" class="btn" style="background:#3d0209;">Download My Gate Pass</button>
                    </form>
                </div>

            <?php elseif($current_view == "pending"): ?>
                <div style="text-align:center; padding:30px 0;">
                    <h2 style="color:var(--maroon);">⏳ Payment Verification In Progress</h2>
                    <p style="color:#665557; margin-bottom:25px; font-size:16px;">The Metra & Co. financial desk is matching your transaction id with our active ledger statements. This loop takes 10 to 15 minutes.</p>
                    <form action="" method="POST">
                        <input type="hidden" name="phone" value="<?php echo $user_phone; ?>">
                        <button type="submit" name="check_status" class="btn" style="max-width:300px; margin:0 auto;">🔄 Refresh Approval Status</button>
                    </form>
                </div>

            <?php elseif($current_view == "ticket"): ?>
                <div class="ticket-box">
                    <h3>METRA & CO.</h3>
                    <div style="font-size:11px; color:var(--accent); text-transform:uppercase; letter-spacing:2px; font-weight:bold;">Official Festival Entry Pass</div>
                    <div class="serial"><?php echo $ticket_data['serial_no']; ?></div>
                    
                    <div class="qr-code">
                        <?php 
                        $setup_url = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/verify.php?serial=" . $ticket_data['serial_no'];
                        $qr_api = "https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=" . urlencode($setup_url);
                        ?>
                        <img src="<?php echo $qr_api; ?>" alt="Verification Code Grid">
                    </div>
                    
                    <div class="ticket-details">
                        <p><b>Lead Visitor:</b> <?php echo $ticket_data['name']; ?></p>
                        <p><b>Admit Count:</b> <span style="color:var(--accent); font-weight:bold;"><?php echo $ticket_data['members']; ?> Person(s) Max</span></p>
                        <p style="border:none; padding:0;"><b>Payment Ledger:</b> Verified (Rs. <?php echo $ticket_data['total_amount']; ?>)</p>
                    </div>
                    <p style="font-size:11px; margin-top:20px; color:#ffcccc; background:rgba(0,0,0,0.3); padding:10px; border-radius:6px; line-height:1.4;">⚠️ Present this original QR panel layout at the checkpoint mobile scanner. Single execution limit framework applies.</p>
                </div>
                <div style="text-align:center; margin-top:30px;">
                    <a href="index.php" class="btn" style="background:transparent; border:1px solid var(--maroon); color:var(--maroon); display:inline-block; width:auto; padding:10px 25px;">Return to Main Site</a>
                </div>
            <?php endif; ?>
        </section>

    </div>

    <!-- CORPORATE STRUCTURAL FOOTER -->
    <footer>
        &copy; 2026 Metra & Co. Creative Workshops & Event Architecture. All Rights Reserved. System Integration Secure Core.
    </footer>

</body>
</html>
<?php
header("ngrok-skip-browser-warning: true"); // ← เพิ่มตรงนี้
// mobile.php - แอปมือถือสำหรับพนักงาน (สแกน QR)
$token = isset($_GET['token']) ? htmlspecialchars($_GET['token']) : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>สแกนเวลาเข้า-ออกงาน</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #d97706;
            --bg: #f1f5f9;
            --card: #ffffff;
        }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: var(--bg);
            min-height: 100vh;
            padding-bottom: 30px;
        }
        .topbar {
            background: linear-gradient(135deg, var(--primary), #1e40af);
            color: white;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 12px rgba(37,99,235,0.4);
        }
        .topbar h1 { font-size: 1.1rem; font-weight: 700; }
        .topbar .time { font-size: 0.85rem; opacity: 0.85; }

        .screen { display: none; padding: 20px; }
        .screen.active { display: block; }

        .card {
            background: var(--card);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .card-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            color: #1e293b;
            background: #f8fafc;
            transition: border-color 0.2s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
        }
        .form-group textarea { resize: vertical; min-height: 80px; }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }
        .btn-sm { padding: 8px 16px; font-size: 0.9rem; width: auto; }

        /* User Badge */
        .user-badge {
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border: 2px solid #bfdbfe;
            border-radius: 16px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .user-avatar {
            width: 48px; height: 48px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .user-info h3 { font-size: 1rem; font-weight: 700; color: #1e3a8a; }
        .user-info p { font-size: 0.8rem; color: #3b82f6; }
        .change-user { margin-left: auto; font-size: 0.75rem; color: #94a3b8; cursor: pointer; }

        /* Scan Type */
        .type-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; }
        .type-btn {
            padding: 20px 12px;
            border-radius: 16px;
            border: 2px solid transparent;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .type-btn .icon { font-size: 2rem; margin-bottom: 6px; }
        .type-btn .label { font-size: 0.9rem; font-weight: 700; }
        .type-btn.in { background: #f0fdf4; border-color: #86efac; color: #15803d; }
        .type-btn.out { background: #fff7ed; border-color: #fdba74; color: #c2410c; }
        .type-btn.in.selected { background: #16a34a; border-color: #16a34a; color: white; }
        .type-btn.out.selected { background: #ea580c; border-color: #ea580c; color: white; }

        /* QR Scanner */
        #reader {
            border-radius: 16px;
            overflow: hidden;
            background: black;
        }
        #reader video { border-radius: 16px; }

        /* Token display */
        .token-card {
            background: #f0f9ff;
            border: 2px dashed #7dd3fc;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            font-size: 0.8rem;
            color: #0369a1;
            word-break: break-all;
            margin-bottom: 16px;
        }

        /* Success/Error */
        .result-card {
            border-radius: 20px;
            padding: 32px 24px;
            text-align: center;
        }
        .result-card.success { background: linear-gradient(135deg, #f0fdf4, #dcfce7); }
        .result-card.error { background: linear-gradient(135deg, #fff1f2, #ffe4e6); }
        .result-icon { font-size: 4rem; margin-bottom: 12px; }
        .result-title { font-size: 1.4rem; font-weight: 700; margin-bottom: 8px; }
        .result-card.success .result-title { color: #15803d; }
        .result-card.error .result-title { color: #be123c; }
        .result-detail { font-size: 0.9rem; color: #475569; line-height: 1.6; }
        .result-time { font-size: 1.8rem; font-weight: 700; color: #1e293b; margin: 8px 0; }

        /* Loading */
        .loading {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; padding: 20px; color: #64748b;
        }
        .spinner {
            width: 20px; height: 20px;
            border: 2px solid #e2e8f0;
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Alert */
        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 16px;
        }
        .alert-info { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .alert-warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }

        .divider { height: 1px; background: #e2e8f0; margin: 16px 0; }

        /* History mini */
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .history-item:last-child { border-bottom: none; }
        .badge {
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .badge-in { background: #dcfce7; color: #15803d; }
        .badge-out { background: #ffedd5; color: #c2410c; }

        .mt-8 { margin-top: 8px; }
        .mt-12 { margin-top: 12px; }
        .mt-16 { margin-top: 16px; }
        .text-sm { font-size: 0.85rem; }
        .text-gray { color: #64748b; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>📋 ลงเวลาทำงาน</h1>
        <div class="time" id="topbarTime"></div>
    </div>

    <!-- หน้า 1: ลงทะเบียน -->
    <div class="screen" id="screenRegister">
        <div class="card" style="margin-top:20px">
            <div class="card-title">👤 ลงทะเบียนครั้งแรก</div>
            <div class="alert alert-info">
                กรอกข้อมูลเพียงครั้งเดียว ระบบจะจำในมือถือของคุณ
            </div>
            <div class="form-group">
                <label>ชื่อ - นามสกุล *</label>
                <input type="text" id="regName" placeholder="เช่น สมชาย ใจดี">
            </div>
            <div class="form-group">
                <label>รหัสพนักงาน (ถ้ามี)</label>
                <input type="text" id="regCode" placeholder="เช่น EMP001">
            </div>
            <div class="form-group">
                <label>แผนก</label>
                <input type="text" id="regDept" placeholder="เช่น ฝ่ายขาย, IT, บัญชี">
            </div>
            <button class="btn btn-primary" onclick="doRegister()">✅ ลงทะเบียน</button>
        </div>
    </div>

    <!-- หน้า 2: หน้าหลัก (มีโปรไฟล์ + ปุ่มสแกน) -->
    <div class="screen" id="screenHome">
        <div style="margin-top:20px" id="userBadgeContainer"></div>

        <div class="card">
            <div class="card-title">📅 ประวัติวันนี้</div>
            <div id="todayHistory">
                <div class="loading"><div class="spinner"></div> กำลังโหลด...</div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">📷 สแกน QR Code</div>
            <div class="alert alert-info">
                สแกน QR Code จากจอในออฟฟิศ หรือกรอก token ด้านล่าง
            </div>
            <button class="btn btn-primary" onclick="startScanner()">
                📷 เปิดกล้องสแกน QR
            </button>
            <div class="divider"></div>
            <div class="text-center text-sm text-gray" style="margin-bottom:8px">หรือกรอก Token ด้วยตนเอง</div>
            <div style="display:flex; gap:8px">
                <input type="text" id="manualToken" placeholder="วาง QR Token ที่นี่" style="flex:1; padding:10px; border:2px solid #e2e8f0; border-radius:10px; font-family:inherit">
                <button class="btn btn-outline btn-sm" onclick="useManualToken()">ใช้</button>
            </div>
        </div>
    </div>

    <!-- หน้า 3: สแกนด้วยกล้อง -->
    <div class="screen" id="screenScanner">
        <div class="card" style="margin-top:20px">
            <div class="card-title">📷 กำลังสแกน QR Code</div>
            <div id="reader"></div>
            <div class="mt-12">
                <button class="btn btn-outline" onclick="stopScanner()">❌ ยกเลิก</button>
            </div>
        </div>
    </div>

    <!-- หน้า 4: ยืนยันและกรอกหมายเหตุ -->
    <div class="screen" id="screenConfirm">
        <div class="card" style="margin-top:20px">
            <div class="card-title">✍️ บันทึกเวลา</div>
            <div id="userBadgeConfirm"></div>
            <div class="divider"></div>
            <p class="text-sm text-gray" style="margin-bottom:12px; font-weight:600">เลือกประเภท:</p>
            <div class="type-buttons">
                <button class="type-btn in" id="btnIn" onclick="selectType('in')">
                    <div class="icon">🟢</div>
                    <div class="label">เข้างาน</div>
                </button>
                <button class="type-btn out" id="btnOut" onclick="selectType('out')">
                    <div class="icon">🔴</div>
                    <div class="label">ออกงาน</div>
                </button>
            </div>
            <div class="form-group">
                <label>📝 หมายเหตุ / งานที่ทำวันนี้ *</label>
                <textarea id="confirmNote" placeholder="เช่น ประชุมทีม, พัฒนาระบบ backend, ติดต่อลูกค้า..."></textarea>
            </div>
            <div class="token-card" id="tokenDisplay"></div>
            <button class="btn btn-success" onclick="submitAttendance()">
                ✅ บันทึกเวลา
            </button>
            <div class="mt-8">
                <button class="btn btn-outline mt-8" onclick="goHome()">← กลับ</button>
            </div>
        </div>
    </div>

    <!-- หน้า 5: ผลลัพธ์ -->
    <div class="screen" id="screenResult">
        <div style="padding:20px; margin-top:20px">
            <div class="result-card" id="resultCard">
                <div class="result-icon" id="resultIcon"></div>
                <div class="result-title" id="resultTitle"></div>
                <div class="result-time" id="resultTime"></div>
                <div class="result-detail" id="resultDetail"></div>
            </div>
            <div class="mt-16">
                <button class="btn btn-primary" onclick="goHome()">🏠 กลับหน้าหลัก</button>
            </div>
        </div>
    </div>

    <script>
    // =============================================
    // State Management
    // =============================================
    let currentEmployee = null;
    let currentToken = '<?= $token ?>';
    let selectedType = 'in';
    let html5QrCode = null;

    const API_BASE = 'api/';

    // =============================================
    // Init
    // =============================================
    window.onload = function() {
        updateTopbarTime();
        setInterval(updateTopbarTime, 1000);
        
        const saved = localStorage.getItem('employee_data');
        if (saved) {
            try {
                currentEmployee = JSON.parse(saved);
                showScreen('screenHome');
                loadTodayHistory();
                updateUserBadge();
                
                // ถ้า URL มี token ให้ไปหน้ายืนยันเลย
                if (currentToken) {
                    setTimeout(() => goToConfirm(currentToken), 500);
                }
            } catch(e) {
                localStorage.removeItem('employee_data');
                showScreen('screenRegister');
            }
        } else {
            showScreen('screenRegister');
        }
    };

    function updateTopbarTime() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2,'0');
        const m = String(now.getMinutes()).padStart(2,'0');
        const s = String(now.getSeconds()).padStart(2,'0');
        document.getElementById('topbarTime').textContent = `${h}:${m}:${s}`;
    }

    function showScreen(id) {
        document.querySelectorAll('.screen').forEach(s => s.classList.remove('active'));
        document.getElementById(id).classList.add('active');
    }

    // =============================================
    // Registration
    // =============================================
    async function doRegister() {
        const name = document.getElementById('regName').value.trim();
        const code = document.getElementById('regCode').value.trim();
        const dept = document.getElementById('regDept').value.trim();
        
        if (!name) {
            alert('กรุณากรอกชื่อ-นามสกุล');
            return;
        }

        const deviceId = getDeviceId();
        
        try {
            const res = await fetch(API_BASE + 'register.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ name, employee_code: code, department: dept, device_id: deviceId })
            });
            const data = await res.json();
            
            if (data.success) {
                currentEmployee = data.employee;
                localStorage.setItem('employee_data', JSON.stringify(currentEmployee));
                showScreen('screenHome');
                loadTodayHistory();
                updateUserBadge();
                
                if (currentToken) {
                    setTimeout(() => goToConfirm(currentToken), 300);
                }
            } else {
                alert('เกิดข้อผิดพลาด: ' + data.message);
            }
        } catch(e) {
            alert('เชื่อมต่อ server ไม่ได้ กรุณาตรวจสอบ XAMPP');
        }
    }

    function getDeviceId() {
        let id = localStorage.getItem('device_id');
        if (!id) {
            id = 'DEV_' + Date.now() + '_' + Math.random().toString(36).substr(2,9);
            localStorage.setItem('device_id', id);
        }
        return id;
    }

    // =============================================
    // User Badge
    // =============================================
    function updateUserBadge() {
        if (!currentEmployee) return;
        const html = `
            <div class="user-badge">
                <div class="user-avatar">👤</div>
                <div class="user-info">
                    <h3>${currentEmployee.name}</h3>
                    <p>${currentEmployee.employee_code || ''} ${currentEmployee.department ? '• ' + currentEmployee.department : ''}</p>
                </div>
                <span class="change-user" onclick="changeUser()">เปลี่ยนผู้ใช้</span>
            </div>`;
        document.getElementById('userBadgeContainer').innerHTML = html;
        document.getElementById('userBadgeConfirm').innerHTML = html.replace('change-user" onclick="changeUser()">', 'change-user" style="display:none">');
    }

    function changeUser() {
        if (confirm('ต้องการเปลี่ยนบัญชีผู้ใช้ใช่ไหม?')) {
            localStorage.removeItem('employee_data');
            currentEmployee = null;
            showScreen('screenRegister');
        }
    }

    // =============================================
    // Today's History
    // =============================================
    async function loadTodayHistory() {
        if (!currentEmployee) return;
        try {
            const res = await fetch(API_BASE + `get_history.php?employee_id=${currentEmployee.id}&today=1`);
            const data = await res.json();
            
            const container = document.getElementById('todayHistory');
            if (!data.records || data.records.length === 0) {
                container.innerHTML = '<p class="text-gray text-sm text-center" style="padding:12px">ยังไม่มีการบันทึกวันนี้</p>';
                return;
            }
            
            container.innerHTML = data.records.map(r => `
                <div class="history-item">
                    <div>
                        <span class="badge badge-${r.type}">${r.type === 'in' ? '🟢 เข้างาน' : '🔴 ออกงาน'}</span>
                        <div class="text-sm text-gray mt-8">${r.note || '-'}</div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-weight:700; font-size:1rem">${r.time}</div>
                    </div>
                </div>
            `).join('');
        } catch(e) {
            document.getElementById('todayHistory').innerHTML = '<p class="text-gray text-sm text-center">โหลดข้อมูลไม่ได้</p>';
        }
    }

    // =============================================
    // QR Scanner
    // =============================================
    function startScanner() {
        showScreen('screenScanner');
        
        html5QrCode = new Html5Qrcode("reader");
        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        
        html5QrCode.start(
            { facingMode: "environment" },
            config,
            (decodedText) => {
                stopScanner();
                // Extract token from URL or use directly
                let token = decodedText;
                try {
                    const url = new URL(decodedText);
                    token = url.searchParams.get('token') || decodedText;
                } catch(e) {}
                goToConfirm(token);
            }
        ).catch(err => {
            alert('ไม่สามารถเปิดกล้องได้: ' + err);
            showScreen('screenHome');
        });
    }

    function stopScanner() {
        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().catch(() => {});
        }
        showScreen('screenHome');
    }

    function useManualToken() {
        const token = document.getElementById('manualToken').value.trim();
        if (!token) { alert('กรุณากรอก token'); return; }
        goToConfirm(token);
    }

    // =============================================
    // Confirm Screen
    // =============================================
    function goToConfirm(token) {
        currentToken = token;
        selectedType = 'in';
        showScreen('screenConfirm');
        selectType('in');
        document.getElementById('tokenDisplay').textContent = '🔑 Token: ' + token.substring(0,16) + '...';
        document.getElementById('confirmNote').value = '';
    }

    function selectType(type) {
        selectedType = type;
        document.getElementById('btnIn').classList.toggle('selected', type === 'in');
        document.getElementById('btnOut').classList.toggle('selected', type === 'out');
    }

    async function submitAttendance() {
        const note = document.getElementById('confirmNote').value.trim();
        if (!note) { alert('กรุณากรอกหมายเหตุ/งานที่ทำ'); return; }
        if (!currentEmployee) { alert('กรุณาลงทะเบียนก่อน'); return; }

        try {
            const res = await fetch(API_BASE + 'scan.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    token: currentToken,
                    employee_id: currentEmployee.id,
                    type: selectedType,
                    note: note
                })
            });
            const data = await res.json();
            showResult(data);
        } catch(e) {
            showResult({ success: false, message: 'เชื่อมต่อ server ไม่ได้' });
        }
    }

    function showResult(data) {
        showScreen('screenResult');
        const card = document.getElementById('resultCard');
        
        if (data.success) {
            card.className = 'result-card success';
            document.getElementById('resultIcon').textContent = data.type === 'in' ? '🟢' : '🔴';
            document.getElementById('resultTitle').textContent = data.type === 'in' ? 'บันทึกเวลาเข้างาน' : 'บันทึกเวลาออกงาน';
            document.getElementById('resultTime').textContent = data.time;
            document.getElementById('resultDetail').innerHTML = `
                <strong>${currentEmployee.name}</strong><br>
                📝 ${data.note}<br>
                <small style="color:#94a3b8; margin-top:8px; display:block">${data.date}</small>
            `;
        } else {
            card.className = 'result-card error';
            document.getElementById('resultIcon').textContent = '❌';
            document.getElementById('resultTitle').textContent = 'บันทึกไม่สำเร็จ';
            document.getElementById('resultTime').textContent = '';
            document.getElementById('resultDetail').textContent = data.message;
        }
    }

    function goHome() {
        currentToken = '';
        showScreen('screenHome');
        loadTodayHistory();
    }
    </script>
</body>
</html>

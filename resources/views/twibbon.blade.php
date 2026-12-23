@extends('layouts.cetak', [
    'seoTitle' => 'DOT Camera & Twibbon — DRP Outstanding Teens',
    'seoDescription' => 'Ambil foto langsung dengan frame resmi DOT Teens GBI ERC Sawangan dan bagikan ke WhatsApp.',
    'seoPath' => '/twibbon',
])

@php
    // Bingkai diganti pengurus lewat dashboard. Kalau belum ada, dipakai bingkai bawaan.
    $frame = public_path('uploads/twibbon/active_frame.png');
    $hasCustomFrame = file_exists($frame);
    $activeFrameUrl = $hasCustomFrame ? asset('uploads/twibbon/active_frame.png') . '?v=' . filemtime($frame) : null;
@endphp

@push('gaya')
    <style>
        #studio { display: grid; grid-template-columns: 1fr 370px; grid-template-rows: auto 1fr; gap: 0 90px; padding-top: 50px; padding-bottom: 110px; }
        #studio .judul { font-size: min(11vw, 146px); }
        .pengantar p { max-width: 460px; margin: 28px 0 0; }
        .layar { grid-column: 2; grid-row: 1 / span 2; position: relative; width: 100%; aspect-ratio: 9 / 16; background: var(--tinta); overflow: hidden; transform: rotate(1deg); }
        .layar > * { position: absolute; inset: 0; width: 100%; height: 100%; }
        #cameraVideo { object-fit: cover; background: #000; }
        #photoCanvas { cursor: grab; }
        #frameOverlay { object-fit: contain; pointer-events: none; }
        .kendali { padding-top: 34px; }
        .kendali .tulis { font-size: 34px; margin-bottom: 14px; }
        #studio:not([data-keadaan="kosong"]) .saat-kosong,
        #studio:not([data-keadaan="kamera"]) .saat-kamera,
        #studio:not([data-keadaan="siap"]) .saat-siap,
        #studio[data-keadaan="kamera"] #photoCanvas { display: none; }
        .geser { display: flex; flex-wrap: wrap; align-items: center; gap: 0 22px; margin-top: 10px; }
        @media (max-width: 820px) {
            #studio { display: flex; flex-direction: column; padding-top: 8px; padding-bottom: 0; }
            #studio .judul { font-size: 17vw; }
            .pengantar p { margin-top: 14px; }
            .layar { width: min(100%, 44dvh); margin: 24px auto; }
            /* Saat memotret dan mengatur, seluruh bingkai harus kelihatan di atas tombol */
            #studio:not([data-keadaan="kosong"]) .pengantar { display: none; }
            #studio:not([data-keadaan="kosong"]) .layar { width: min(100%, 27dvh); margin: 4px auto 16px; }
            /* Tombol selalu terjangkau jempol */
            .kendali { position: sticky; bottom: 0; z-index: 5; margin: 0 -20px; padding: 14px 20px calc(16px + env(safe-area-inset-bottom, 0px)); background: var(--kertas); border-top: 2.5px solid var(--tinta); }
            .kendali .tulis { font-size: 28px; margin-bottom: 8px; }
            .geser { gap: 0 16px; margin-top: 0; }
        }
    </style>
@endpush

@section('content')
<div class="w" id="studio" data-keadaan="kosong">
    <div class="pengantar">
        <h1 class="judul merah">Pasang<br>fotomu</h1>
        <p>Ambil foto atau pilih dari galeri, pasang di bingkai DOT, lalu kirim ke WhatsApp. Fotomu diproses di HP-mu sendiri, tidak dikirim ke kami.</p>
    </div>

    <div class="layar">
        <canvas id="photoCanvas" width="1080" height="1920" role="img" aria-label="Pratinjau foto dengan bingkai DOT"></canvas>
        <video id="cameraVideo" class="saat-kamera" autoplay playsinline webkit-playsinline muted></video>
        @if ($activeFrameUrl)
            <img id="frameOverlay" src="{{ $activeFrameUrl }}" alt="">
        @else
            <img id="frameOverlay" src="data:," alt="" hidden>
        @endif
    </div>

    <div class="kendali">
        <div class="saat-kosong">
            <div class="baris">
                <button type="button" id="btnToggleCamera" class="tombol">Buka kamera</button>
                <button type="button" class="tautan" onclick="triggerFileUpload()">Pilih dari galeri</button>
                <button type="button" class="tautan" onclick="triggerNativeCamera()">Pakai kamera HP</button>
            </div>
        </div>
        <div class="saat-kamera">
            <div class="baris">
                <button type="button" id="btnSnap" class="tombol">Jepret</button>
                <button type="button" id="btnSwitchCamera" class="tautan">Balik kamera</button>
                <button type="button" class="tautan" onclick="stopCamera()">Tutup kamera</button>
            </div>
        </div>
        <div class="saat-siap">
            <p class="tulis">geser fotonya sampai pas</p>
            <div class="baris">
                <button type="button" id="btnShareWa" class="tombol">Kirim ke WhatsApp</button>
                <button type="button" id="btnDownloadImg" class="tautan">Simpan foto</button>
                <button type="button" class="tautan" onclick="triggerFileUpload()">Ganti foto</button>
            </div>
            <div class="geser" role="group" aria-label="Geser foto">
                <button type="button" class="tautan" onclick="nudgeImg(-25, 0)">Kiri</button>
                <button type="button" class="tautan" onclick="nudgeImg(25, 0)">Kanan</button>
                <button type="button" class="tautan" onclick="nudgeImg(0, -25)">Naik</button>
                <button type="button" class="tautan" onclick="nudgeImg(0, 25)">Turun</button>
                <button type="button" class="tautan" id="btnReset">Ulang</button>
            </div>
        </div>
        <input type="file" id="fileUploadInput" accept="image/*" hidden>
        <input type="file" id="nativeCameraInput" accept="image/*" capture="user" hidden>
    </div>
</div>
@endsection

@push('akhir')
<script>
const hasCustomFrame = {{ $hasCustomFrame ? 'true' : 'false' }};
const activeFrameUrl = "{{ $activeFrameUrl }}";

const studio = document.getElementById('studio');
const cameraVideo = document.getElementById('cameraVideo');
const photoCanvas = document.getElementById('photoCanvas');
const ctx = photoCanvas.getContext('2d');
const frameOverlay = document.getElementById('frameOverlay');

const btnToggleCamera = document.getElementById('btnToggleCamera');
const btnSnap = document.getElementById('btnSnap');
const btnSwitchCamera = document.getElementById('btnSwitchCamera');
const fileUploadInput = document.getElementById('fileUploadInput');
const nativeCameraInput = document.getElementById('nativeCameraInput');

let cameraStream = null;
let isCameraActive = false;
let facingMode = 'user'; // 'user' (selfie) or 'environment' (back camera)

let loadedImage = null;
let imgX = 0;
let imgY = 0;
let imgScale = 1;
let imgRotation = 0;
let isFlipped = false;

let isDragging = false;
let dragStartX = 0;
let dragStartY = 0;

function triggerFileUpload() {
    fileUploadInput.value = '';
    fileUploadInput.click();
}

function triggerNativeCamera() {
    nativeCameraInput.value = '';
    nativeCameraInput.click();
}

function nudgeImg(dx, dy) {
    if (!loadedImage) return;
    imgX += dx;
    imgY += dy;
    renderCanvas();
}

// ==========================================
// SINKRONISASI TAMPILAN KONTROL & TOMBOL
// ==========================================
function updateUIState() {
    // Tombol dan tampilan mengikuti data-keadaan: kosong | kamera | siap
    studio.dataset.keadaan = isCameraActive ? 'kamera' : (loadedImage ? 'siap' : 'kosong');
    photoCanvas.style.touchAction = loadedImage && !isCameraActive ? 'none' : 'auto';
}

// ==========================================
// DEFAULT FRAME PROCEDURAL (JIKA ADMIN BELUM UPLOAD PNG)
// ==========================================
// Dipakai selama admin belum mengunggah bingkai (uploads/twibbon/active_frame.png)
const logo = new Image();
logo.src = "{{ asset('images/logo.png') }}";
function drawDefaultFrameOverlay() {
    const w = photoCanvas.width, h = photoCanvas.height, atas = h - 470;
    ctx.save();

    // Kertas merah sobek di bawah
    ctx.fillStyle = '#B22726';
    ctx.beginPath();
    ctx.moveTo(0, h);
    [[0, 24], [.1, 6], [.22, 30], [.35, 10], [.48, 34], [.6, 8], [.73, 28], [.86, 4], [1, 20]].forEach(([x, y]) => ctx.lineTo(w * x, atas + y));
    ctx.lineTo(w, h);
    ctx.fill();

    ctx.fillStyle = '#FFF8E8';
    ctx.font = '900 176px "Passion One", Impact, sans-serif';
    ctx.fillText('MINGGU SIANG', 56, atas + 190, w - 112);
    ctx.fillText('KITA KUMPUL', 56, atas + 322, w - 112);
    ctx.font = '400 42px "Contrail One", sans-serif';
    ctx.fillText('Jam 12.00, GBI ERC Sawangan', 58, atas + 398);
    ctx.textAlign = 'right';
    ctx.fillText('@dot_teens', w - 58, atas + 398);

    // Label logo di pojok
    ctx.fillStyle = '#1C1916';
    ctx.beginPath();
    ctx.moveTo(56, 0); ctx.lineTo(306, 0); ctx.lineTo(302, 176); ctx.lineTo(186, 182); ctx.lineTo(56, 174);
    ctx.fill();
    if (logo.complete && logo.naturalWidth) {
        const lw = 210, lh = lw * logo.naturalHeight / logo.naturalWidth;
        ctx.drawImage(logo, 76, 90 - lh / 2, lw, lh);
    }
    ctx.restore();
}

// ==========================================
// RENDER CANVAS UTAMA
// ==========================================
function renderCanvas() {
    ctx.clearRect(0, 0, photoCanvas.width, photoCanvas.height);

    // Background fill
    ctx.fillStyle = '#1C1916';
    ctx.fillRect(0, 0, photoCanvas.width, photoCanvas.height);

    // Render photo
    if (loadedImage) {
        ctx.save();
        ctx.translate(photoCanvas.width / 2 + imgX, photoCanvas.height / 2 + imgY);
        ctx.rotate((imgRotation * Math.PI) / 180);
        if (isFlipped) {
            ctx.scale(-1, 1);
        }

        const scaledW = loadedImage.width * imgScale;
        const scaledH = loadedImage.height * imgScale;

        ctx.drawImage(loadedImage, -scaledW / 2, -scaledH / 2, scaledW, scaledH);
        ctx.restore();
    }

    // If using procedural default frame, draw it on canvas
    if (!hasCustomFrame) {
        drawDefaultFrameOverlay();
    }
}

// ==========================================
// LIVE CAMERA MECHANISM (getUserMedia)
// ==========================================
async function startCamera() {
    stopCamera(); // Pastikan stream lama berhenti
    try {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            triggerNativeCamera();
            return;
        }

        const constraints = {
            video: {
                facingMode: { ideal: facingMode },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        };

        try {
            cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
        } catch (fallbackErr) {
            console.warn("Retrying with simple video constraint:", fallbackErr);
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        }

        cameraVideo.srcObject = cameraStream;
        cameraVideo.style.transform = (facingMode === 'user') ? 'scaleX(-1)' : 'scaleX(1)';

        // Tampilkan video dulu: Safari iPhone tidak mau memutar video yang tersembunyi
        isCameraActive = true;
        updateUIState();
        await cameraVideo.play();

    } catch (err) {
        console.warn("Camera access error, langsung buka kamera bawaan HP:", err);
        stopCamera();
        triggerNativeCamera();
    }
}

function stopCamera() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
    if (cameraVideo) {
        cameraVideo.pause();
        cameraVideo.srcObject = null;
    }

    isCameraActive = false;
    updateUIState();
}

btnToggleCamera.addEventListener('click', startCamera);

btnSwitchCamera.addEventListener('click', function() {
    facingMode = (facingMode === 'user') ? 'environment' : 'user';
    startCamera();
});

// ==========================================
// JEPRET FOTO DARI KAMERA LIVE
// ==========================================
btnSnap.addEventListener('click', function() {
    if (!cameraVideo || !isCameraActive) return;

    // Capture frame from video onto a temporary canvas
    const tempCanvas = document.createElement('canvas');
    const vW = cameraVideo.videoWidth || 1080;
    const vH = cameraVideo.videoHeight || 1920;
    tempCanvas.width = vW;
    tempCanvas.height = vH;
    const tempCtx = tempCanvas.getContext('2d');

    // If front selfie camera, flip naturally
    if (facingMode === 'user') {
        tempCtx.translate(vW, 0);
        tempCtx.scale(-1, 1);
    }
    tempCtx.drawImage(cameraVideo, 0, 0, vW, vH);

    // Convert to image object
    const snappedImg = new Image();
    snappedImg.onload = function() {
        loadedImage = snappedImg;
        imgX = 0;
        imgY = 0;
        imgRotation = 0;
        isFlipped = false;

        const scaleX = photoCanvas.width / loadedImage.width;
        const scaleY = photoCanvas.height / loadedImage.height;
        imgScale = Math.max(scaleX, scaleY);

        // Matikan kamera setelah jepret agar user bisa atur & share
        stopCamera();
        renderCanvas();
        updateUIState();
    };
    snappedImg.src = tempCanvas.toDataURL('image/jpeg', 0.95);
});

// Helper untuk memproses file gambar (dari galeri atau kamera HP)
function handleImageFile(file) {
    if (!file) return;
    stopCamera();

    const reader = new FileReader();
    reader.onload = function(evt) {
        const img = new Image();
        img.onload = function() {
            loadedImage = img;
            imgX = 0;
            imgY = 0;
            imgRotation = 0;
            isFlipped = false;

            const scaleX = photoCanvas.width / loadedImage.width;
            const scaleY = photoCanvas.height / loadedImage.height;
            imgScale = Math.max(scaleX, scaleY);

            renderCanvas();
            updateUIState();
        };
        img.src = evt.target.result;
    };
    reader.readAsDataURL(file);
}

// ==========================================
// UPLOAD DARI FILE GALERI HP & NATIVE CAMERA
// ==========================================
fileUploadInput.addEventListener('change', function(e) {
    handleImageFile(e.target.files[0]);
});

nativeCameraInput.addEventListener('change', function(e) {
    handleImageFile(e.target.files[0]);
});

// ==========================================
// TOUCH & MOUSE GESTURES (DRAG POSISI FOTO)
// ==========================================
function getPos(e) {
    const rect = photoCanvas.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    return {
        x: (clientX - rect.left) * (photoCanvas.width / rect.width),
        y: (clientY - rect.top) * (photoCanvas.height / rect.height)
    };
}

photoCanvas.addEventListener('mousedown', function(e) {
    if (!loadedImage) return;
    isDragging = true;
    const p = getPos(e);
    dragStartX = p.x - imgX;
    dragStartY = p.y - imgY;
    photoCanvas.style.cursor = 'grabbing';
});

window.addEventListener('mousemove', function(e) {
    if (!isDragging || !loadedImage) return;
    const p = getPos(e);
    imgX = p.x - dragStartX;
    imgY = p.y - dragStartY;
    renderCanvas();
});

window.addEventListener('mouseup', function() {
    isDragging = false;
    photoCanvas.style.cursor = 'grab';
});

photoCanvas.addEventListener('touchstart', function(e) {
    if (!loadedImage) return; // Jika belum ada foto, sentuhan bebas scroll halaman!
    isDragging = true;
    const p = getPos(e);
    dragStartX = p.x - imgX;
    dragStartY = p.y - imgY;
}, { passive: true });

window.addEventListener('touchmove', function(e) {
    if (!isDragging || !loadedImage) return;
    // Hanya prevent default saat user sedang aktif menggeser foto di dalam kanvas
    if (e.cancelable) {
        e.preventDefault();
    }
    const p = getPos(e);
    imgX = p.x - dragStartX;
    imgY = p.y - dragStartY;
    renderCanvas();
}, { passive: false });

window.addEventListener('touchend', function() {
    isDragging = false;
});

// ==========================================
// RESET POSISI FOTO
// ==========================================
const btnReset = document.getElementById('btnReset');
if (btnReset) {
    btnReset.addEventListener('click', function() {
        if (!loadedImage) return;
        imgX = 0;
        imgY = 0;
        renderCanvas();
    });
}

// ==========================================
// GENERATE FINAL COMPOSITE IMAGE (PHOTO + OVERLAY)
// ==========================================
async function getFinalCompositeBlob() {
    // Render everything to canvas first
    renderCanvas();

    // Create export canvas of exactly 1080x1920
    const exportCanvas = document.createElement('canvas');
    exportCanvas.width = photoCanvas.width;
    exportCanvas.height = photoCanvas.height;
    const exportCtx = exportCanvas.getContext('2d');

    // 1. Draw photo layer
    exportCtx.drawImage(photoCanvas, 0, 0);

    // 2. Draw custom frame overlay on top if exists
    if (hasCustomFrame && frameOverlay && frameOverlay.complete && frameOverlay.naturalWidth > 0) {
        exportCtx.drawImage(frameOverlay, 0, 0, exportCanvas.width, exportCanvas.height);
    }

    return new Promise((resolve) => {
        exportCanvas.toBlob((blob) => {
            resolve(blob);
        }, 'image/png', 1.0);
    });
}

// ==========================================
// SHARE LANGSUNG KE WHATSAPP (WEB SHARE API)
// ==========================================
document.getElementById('btnShareWa').addEventListener('click', async function() {
    if (!loadedImage) {
        return;
    }

    const blob = await getFinalCompositeBlob();
    if (!blob) return;

    const file = new File([blob], 'DOT_Teens_Twibbon.png', { type: 'image/png' });
    const shareText = "Halo! Ini twibbon DOT Teens aku. Ayo ikutan juga di https://dotsawangan.com/twibbon";

    // Cek apakah browser mendukung Web Share API dengan attachment file (Android/iOS Chrome/Safari)
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
        try {
            await navigator.share({
                files: [file],
                title: 'Twibbon DOT Teens',
                text: shareText
            });
        } catch (err) {
            if (err.name !== 'AbortError') {
                fallbackDownloadAndWa(blob, shareText);
            }
        }
    } else {
        // Fallback untuk desktop atau browser yang tidak mendukung file sharing
        fallbackDownloadAndWa(blob, shareText);
    }
});

function fallbackDownloadAndWa(blob, text) {
    // 1. Download file otomatis
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `DOT_Teens_${Date.now()}.png`;
    a.click();

    // 2. Buka WhatsApp
    setTimeout(() => {
        window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
    }, 800);
}

// ==========================================
// DOWNLOAD MANUAL KE GALERI
// ==========================================
document.getElementById('btnDownloadImg').addEventListener('click', async function() {
    if (!loadedImage) {
        return;
    }

    const blob = await getFinalCompositeBlob();
    if (!blob) return;

    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `DOT_Teens_${Date.now()}.png`;
    a.click();
    URL.revokeObjectURL(url);
});

// Mulai: gambar bingkai lagi setelah huruf dan logo selesai dimuat
renderCanvas();
updateUIState();
logo.addEventListener('load', renderCanvas);
Promise.all(['900 176px "Passion One"', '400 42px "Contrail One"'].map((f) => document.fonts.load(f))).then(renderCanvas, () => {});
</script>
@endpush

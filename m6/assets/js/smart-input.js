/**
 * DompetKu Smart Input Helpers
 * - Live Rupiah preview
 * - Quick nominal chips & quick presets
 * - Voice-to-Transaction (Web Speech API, id-ID)
 * - Camera / Photo Receipt Scanner (Tesseract.js client-side OCR)
 * - PWA Service Worker registration
 */
(function (window, document) {
    'use strict';

    function formatRp(val) {
        const num = Number(val);
        if (!Number.isFinite(num) || num <= 0) return '';
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function attachRupiahPreview(inputEl, previewEl) {
        if (!inputEl || !previewEl) return;
        const update = () => {
            const formatted = formatRp(inputEl.value);
            if (formatted) {
                previewEl.textContent = 'Terbaca: ' + formatted;
                previewEl.style.opacity = '1';
            } else {
                previewEl.textContent = '';
                previewEl.style.opacity = '0';
            }
        };
        inputEl.addEventListener('input', update);
        inputEl.addEventListener('change', update);
        update();
    }

    function initAllRupiahPreviews() {
        document.querySelectorAll('[data-rupiah-preview]').forEach((input) => {
            const targetId = input.getAttribute('data-rupiah-preview');
            const previewEl = document.getElementById(targetId);
            attachRupiahPreview(input, previewEl);
        });
    }

    function addSmartAmount(inputId, amount) {
        const input = document.getElementById(inputId || 'inputJumlah');
        if (!input) return;
        const current = parseFloat(input.value) || 0;
        input.value = Math.max(0, current + amount);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function clearSmartAmount(inputId) {
        const input = document.getElementById(inputId || 'inputJumlah');
        if (!input) return;
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function selectMatchingCategory(selectEl, text, jenis) {
        if (!selectEl) return;
        const lower = (text || '').toLowerCase();
        const options = Array.from(selectEl.options).filter((o) => o.value !== '');
        const matchingJenis = options.filter(
            (o) => !jenis || (o.getAttribute('data-jenis') || '').toLowerCase() === jenis.toLowerCase()
        );
        const pool = matchingJenis.length > 0 ? matchingJenis : options;

        const keywordMap = [
            { keys: ['makan', 'nasi', 'ayam', 'bakso', 'mie', 'warteg', 'kopi', 'minum', 'jajan', 'snack', 'cafe', 'resto', 'sarapan', 'lunch', 'dinner'], cats: ['makan', 'konsumsi', 'kuliner', 'jajan', 'minum', 'food'] },
            { keys: ['bensin', 'ojek', 'gojek', 'grab', 'maxim', 'parkir', 'tol', 'kereta', 'krl', 'bus', 'transjakarta', 'transport', 'pertalite', 'pertamax'], cats: ['transport', 'bensin', 'perjalanan', 'kendaraan'] },
            { keys: ['kos', 'kontrak', 'listrik', 'air', 'pdam', 'wifi', 'internet', 'kuota', 'pulsa', 'paket data', 'pln'], cats: ['kos', 'tagihan', 'utilitas', 'internet', 'pulsa', 'komunikasi'] },
            { keys: ['buku', 'print', 'fotokopi', 'kampus', 'kuliah', 'tugas', 'alat tulis', 'atk', 'ukt', 'seminar'], cats: ['kuliah', 'pendidikan', 'kampus', 'alat tulis', 'atk'] },
            { keys: ['belanja', 'indomaret', 'alfamart', 'supermarket', 'sabun', 'baju', 'shopee', 'tokopedia', 'lazada'], cats: ['belanja', 'kebutuhan', 'harian', 'shopping'] },
            { keys: ['obat', 'apotek', 'dokter', 'klinik', 'kesehatan', 'vitamin'], cats: ['kesehatan', 'obat', 'medis'] },
            { keys: ['gaji', 'saku', 'ortu', 'orang tua', 'kiriman', 'beasiswa', 'bonus', 'freelance', 'proyek', 'transfer'], cats: ['uang saku', 'gaji', 'kiriman', 'beasiswa', 'pemasukan', 'bonus', 'freelance'] }
        ];

        for (const group of keywordMap) {
            if (group.keys.some((k) => lower.includes(k))) {
                const found = pool.find((o) =>
                    group.cats.some((c) => o.textContent.toLowerCase().includes(c))
                );
                if (found) {
                    selectEl.value = found.value;
                    selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }
            }
        }

        const direct = pool.find((o) => {
            const catName = o.textContent.replace(/\[.*?\]\s*/g, '').trim().toLowerCase();
            return catName && lower.includes(catName);
        });
        if (direct) {
            selectEl.value = direct.value;
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }

        if (pool.length > 0 && (!selectEl.value || selectEl.options[selectEl.selectedIndex]?.style.display === 'none')) {
            selectEl.value = pool[0].value;
            selectEl.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function applyQuickPreset(preset, opts) {
        const cfg = opts || {};
        const jenis = preset.jenis || 'Pengeluaran';
        if (typeof cfg.setJenis === 'function') {
            cfg.setJenis(jenis);
        }
        const judulEl = document.getElementById(cfg.judulId || 'inputJudul');
        const jumlahEl = document.getElementById(cfg.jumlahId || 'inputJumlah');
        const katEl = document.getElementById(cfg.kategoriId || 'selectKategori');
        const catatanEl = document.getElementById(cfg.catatanId || 'inputCatatan');

        if (judulEl && preset.judul) judulEl.value = preset.judul;
        if (jumlahEl && preset.jumlah) {
            jumlahEl.value = preset.jumlah;
            jumlahEl.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (catatanEl && preset.catatan !== undefined) catatanEl.value = preset.catatan;
        if (katEl) selectMatchingCategory(katEl, (preset.judul || '') + ' ' + (preset.keyword || ''), jenis);
    }

    function parseIndonesianSpeech(transcript) {
        const raw = (transcript || '').trim();
        const lower = raw.toLowerCase()
            .replace(/\brp\.?\s*/gi, '')
            .replace(/\brupiah\b/gi, '');

        const incomeKeywords = ['terima', 'dapat', 'pemasukan', 'gaji', 'uang saku', 'kiriman', 'bonus', 'beasiswa', 'jual', 'masuk', 'transfer masuk'];
        const jenis = incomeKeywords.some((k) => lower.includes(k)) ? 'Pemasukan' : 'Pengeluaran';

        let normalized = lower
            .replace(/\bseribu\b/g, '1000')
            .replace(/\bsejuta\b/g, '1000000')
            .replace(/\bseratus\b/g, '100')
            .replace(/\bsetengah juta\b/g, '500000');

        const wordNums = {
            'satu': 1, 'dua': 2, 'tiga': 3, 'empat': 4, 'lima': 5,
            'enam': 6, 'tujuh': 7, 'delapan': 8, 'sembilan': 9, 'sepuluh': 10,
            'sebelas': 11, 'dua belas': 12, 'lima belas': 15, 'dua puluh': 20,
            'dua puluh lima': 25, 'tiga puluh': 30, 'empat puluh': 40,
            'lima puluh': 50, 'tujuh puluh lima': 75
        };
        Object.keys(wordNums)
            .sort((a, b) => b.length - a.length)
            .forEach((w) => {
                normalized = normalized.replace(new RegExp('\\b' + w + '\\b', 'g'), String(wordNums[w]));
            });

        let amount = 0;
        const multMatch = normalized.match(/(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k|ratus)\b/i);
        if (multMatch) {
            const base = parseFloat(multMatch[1].replace(',', '.'));
            const unit = multMatch[2].toLowerCase();
            if (unit === 'juta' || unit === 'jt') amount = Math.round(base * 1000000);
            else if (unit === 'ribu' || unit === 'rb' || unit === 'k') amount = Math.round(base * 1000);
            else if (unit === 'ratus') amount = Math.round(base * 100);
        } else {
            const numMatch = normalized.match(/(\d{1,3}(?:[.,]\d{3})+|\d{3,9})/);
            if (numMatch) {
                amount = parseInt(numMatch[1].replace(/[.,]/g, ''), 10) || 0;
            }
        }

        let cleanTitle = raw
            .replace(/\b(rp\.?|rupiah|sebesar|senilai|harganya|harga|tadi|barusan)\b/gi, '')
            .replace(/\b(\d+(?:[.,]\d+)?)\s*(juta|jt|ribu|rb|k|ratus)?\b/gi, '')
            .replace(/\b(seribu|sejuta|seratus|setengah juta)\b/gi, '')
            .replace(/\s+/g, ' ')
            .trim();

        if (!cleanTitle) {
            cleanTitle = jenis === 'Pemasukan' ? 'Pemasukan Suara' : 'Pengeluaran Suara';
        } else {
            cleanTitle = cleanTitle.charAt(0).toUpperCase() + cleanTitle.slice(1);
        }

        return { jenis, amount, judul: cleanTitle, raw };
    }

    function startVoiceTransaction(opts) {
        const cfg = opts || {};
        const statusEl = document.getElementById(cfg.statusId);
        const setStatus = (msg, isError) => {
            if (!statusEl) return;
            statusEl.style.display = msg ? 'block' : 'none';
            statusEl.className = 'small mt-2 px-2 py-1 rounded-3 ' + (isError ? 'text-danger bg-danger bg-opacity-10' : 'text-info bg-info bg-opacity-10');
            statusEl.textContent = msg;
        };

        const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRec) {
            setStatus('Browser ini belum mendukung input suara. Gunakan Chrome/Edge terbaru.', true);
            return;
        }

        const recognition = new SpeechRec();
        recognition.lang = 'id-ID';
        recognition.interimResults = false;
        recognition.maxAlternatives = 1;

        setStatus('Mendengarkan... Ucapkan misal: "Beli nasi goreng 25 ribu"', false);

        recognition.onresult = (event) => {
            const transcript = event.results?.[0]?.[0]?.transcript || '';
            const parsed = parseIndonesianSpeech(transcript);

            if (typeof cfg.setJenis === 'function') cfg.setJenis(parsed.jenis);
            const judulEl = document.getElementById(cfg.judulId || 'inputJudul');
            const jumlahEl = document.getElementById(cfg.jumlahId || 'inputJumlah');
            const katEl = document.getElementById(cfg.kategoriId || 'selectKategori');
            const catatanEl = document.getElementById(cfg.catatanId || 'inputCatatan');

            if (judulEl) judulEl.value = parsed.judul;
            if (jumlahEl && parsed.amount > 0) {
                jumlahEl.value = parsed.amount;
                jumlahEl.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (catatanEl) catatanEl.value = 'Input Suara: "' + parsed.raw + '"';
            if (katEl) selectMatchingCategory(katEl, parsed.raw, parsed.jenis);

            setStatus('Terdeteksi: "' + parsed.raw + '"' + (parsed.amount > 0 ? ' (' + formatRp(parsed.amount) + ')' : ' — silakan lengkapi nominal.'), false);
        };

        recognition.onerror = (event) => {
            let errMsg = 'Gagal mengenali suara.';
            if (event.error === 'not-allowed') errMsg = 'Izin mikrofon ditolak. Aktifkan izin mic di browser.';
            else if (event.error === 'no-speech') errMsg = 'Tidak ada suara terdeteksi. Silakan coba lagi.';
            setStatus(errMsg, true);
        };

        try {
            recognition.start();
        } catch (e) {
            setStatus('Mikrofon sedang aktif atau tidak tersedia.', true);
        }
    }

    let tesseractLoadingPromise = null;
    function loadTesseract() {
        if (window.Tesseract) return Promise.resolve(window.Tesseract);
        if (tesseractLoadingPromise) return tesseractLoadingPromise;

        tesseractLoadingPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
            script.async = true;
            script.onload = () => resolve(window.Tesseract);
            script.onerror = () => {
                tesseractLoadingPromise = null;
                reject(new Error('Gagal memuat pustaka OCR Tesseract.js'));
            };
            document.head.appendChild(script);
        });
        return tesseractLoadingPromise;
    }

    function parseReceiptText(text) {
        const lines = (text || '')
            .split(/\r?\n/)
            .map((l) => l.trim())
            .filter((l) => l.length > 1);

        const parseAmountFromLine = (line) => {
            const matches = line.match(/(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d{4,9})/gi);
            if (!matches) return 0;
            let best = 0;
            for (const m of matches) {
                const digits = parseInt(m.replace(/[^\d]/g, ''), 10);
                if (digits >= 500 && digits <= 500000000 && digits > best) {
                    best = digits;
                }
            }
            return best;
        };

        let detectedAmount = 0;
        const totalRegex = /\b(grand\s*total|total\s*bayar|total\s*belanja|total\s*harga|jumlah\s*bayar|tagihan|total)\b/i;
        for (let i = lines.length - 1; i >= 0; i--) {
            if (totalRegex.test(lines[i])) {
                const val = parseAmountFromLine(lines[i]);
                if (val > 0) {
                    detectedAmount = val;
                    break;
                }
            }
        }

        if (detectedAmount === 0) {
            for (const line of lines) {
                const val = parseAmountFromLine(line);
                if (val > detectedAmount) detectedAmount = val;
            }
        }

        const skipHeader = /^(struk|nota|receipt|invoice|tanggal|tgl|kasir|no\.|jl\.|jalan|telp|npwp)/i;
        const merchantLine = lines.find((l) => !skipHeader.test(l) && /[a-zA-Z]{3,}/.test(l)) || '';
        const cleanMerchant = merchantLine.replace(/[^a-zA-Z0-9\s\-&]/g, '').trim().slice(0, 40);
        const judul = cleanMerchant ? 'Struk ' + cleanMerchant : 'Scan Struk Belanja';

        return {
            amount: detectedAmount,
            judul,
            rawText: lines.slice(0, 8).join(' | ')
        };
    }

    async function scanReceiptImage(fileInput, opts) {
        const cfg = opts || {};
        const file = fileInput?.files?.[0];
        if (!file) return;

        const statusEl = document.getElementById(cfg.statusId);
        const setStatus = (msg, isError) => {
            if (!statusEl) return;
            statusEl.style.display = msg ? 'block' : 'none';
            statusEl.className = 'small mt-2 px-2 py-1 rounded-3 ' + (isError ? 'text-danger bg-danger bg-opacity-10' : 'text-info bg-info bg-opacity-10');
            statusEl.textContent = msg;
        };

        try {
            setStatus('Menyiapkan pemindai struk (OCR)...', false);
            const Tesseract = await loadTesseract();

            const result = await Tesseract.recognize(file, 'ind+eng', {
                logger: (m) => {
                    if (m.status === 'recognizing text' && typeof m.progress === 'number') {
                        setStatus('Membaca struk... ' + Math.round(m.progress * 100) + '%', false);
                    }
                }
            });

            const parsed = parseReceiptText(result?.data?.text || '');
            if (typeof cfg.setJenis === 'function') cfg.setJenis('Pengeluaran');

            const judulEl = document.getElementById(cfg.judulId || 'inputJudul');
            const jumlahEl = document.getElementById(cfg.jumlahId || 'inputJumlah');
            const katEl = document.getElementById(cfg.kategoriId || 'selectKategori');
            const catatanEl = document.getElementById(cfg.catatanId || 'inputCatatan');

            if (judulEl && parsed.judul) judulEl.value = parsed.judul;
            if (jumlahEl && parsed.amount > 0) {
                jumlahEl.value = parsed.amount;
                jumlahEl.dispatchEvent(new Event('input', { bubbles: true }));
            }
            if (catatanEl) {
                catatanEl.value = parsed.rawText ? 'Scan Struk: ' + parsed.rawText.slice(0, 140) : 'Scan Struk Kamera';
            }
            if (katEl) selectMatchingCategory(katEl, parsed.judul + ' ' + parsed.rawText, 'Pengeluaran');

            if (parsed.amount > 0) {
                setStatus('Struk terbaca: ' + parsed.judul + ' (' + formatRp(parsed.amount) + '). Silakan cek sebelum simpan.', false);
            } else {
                setStatus('Teks struk terbaca, namun nominal total belum terdeteksi otomatis. Silakan isi nominal.', true);
            }
        } catch (err) {
            setStatus('Gagal memindai struk. Pastikan koneksi internet aktif atau gambar cukup jelas.', true);
        } finally {
            fileInput.value = '';
        }
    }

    function registerDompetkuSW(swPath) {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register(swPath || 'sw.js').catch(() => {});
            });
        }
    }

    function syncCategoryChips(selectId, chipContainerId) {
        const selectEl = document.getElementById(selectId || 'selectKategori');
        const container = document.getElementById(chipContainerId || 'kategoriChipPicker');
        if (!selectEl || !container) return;

        const currentVal = selectEl.value;
        const hiddenJenis = document.getElementById('hiddenInputJenis')?.value || document.getElementById('hiddenDeskInputJenis')?.value || '';

        container.querySelectorAll('[data-kat-id]').forEach((btn) => {
            const jenis = btn.getAttribute('data-kat-jenis') || '';
            const id = btn.getAttribute('data-kat-id') || '';
            const visible = !hiddenJenis || jenis === hiddenJenis;
            btn.classList.toggle('d-none', !visible);
            btn.classList.toggle('d-inline-flex', visible);
            if (id === currentVal && visible) {
                btn.classList.remove('btn-ios-secondary');
                btn.classList.add('btn-ios-primary', 'active');
            } else {
                btn.classList.remove('btn-ios-primary', 'active');
                btn.classList.add('btn-ios-secondary');
            }
        });
    }

    function pickCategoryChip(btn, selectId, judulId, chipContainerId) {
        const selectEl = document.getElementById(selectId || 'selectKategori');
        const judulEl = document.getElementById(judulId || 'inputJudul');
        if (!selectEl || !btn) return;

        const katId = btn.getAttribute('data-kat-id');
        const katNama = btn.getAttribute('data-kat-nama') || '';
        selectEl.value = katId;

        if (judulEl && (!judulEl.value.trim() || judulEl.getAttribute('data-autofill') === '1')) {
            judulEl.value = katNama;
            judulEl.setAttribute('data-autofill', '1');
        }
        syncCategoryChips(selectId, chipContainerId);
    }

    function initCategoryChips() {
        const selectEl = document.getElementById('selectKategori');
        const judulEl = document.getElementById('inputJudul');
        if (judulEl) {
            judulEl.addEventListener('input', () => {
                judulEl.removeAttribute('data-autofill');
            });
        }
        if (selectEl) {
            selectEl.addEventListener('change', () => syncCategoryChips('selectKategori', 'kategoriChipPicker'));
            const obs = new MutationObserver(() => syncCategoryChips('selectKategori', 'kategoriChipPicker'));
            obs.observe(selectEl, { childList: true, subtree: true, attributes: true });
        }
        syncCategoryChips('selectKategori', 'kategoriChipPicker');
    }

    function applySplitBill(totalId, peopleId, jumlahId, catatanId) {
        const totalEl = document.getElementById(totalId);
        const peopleEl = document.getElementById(peopleId);
        const jumlahEl = document.getElementById(jumlahId || 'inputJumlah');
        const catatanEl = document.getElementById(catatanId || 'inputCatatan');
        if (!totalEl || !peopleEl || !jumlahEl) return;

        const total = parseFloat(totalEl.value) || 0;
        const people = Math.max(2, parseInt(peopleEl.value || '2', 10));
        if (total <= 0) return;

        const share = Math.round(total / people);
        jumlahEl.value = share;
        jumlahEl.dispatchEvent(new Event('input', { bubbles: true }));
        if (catatanEl) {
            catatanEl.value = 'Patungan ' + people + ' orang (Total ' + formatRp(total) + ')';
        }
    }

    function initPinLock() {
        const savedPin = localStorage.getItem('dompetku_pin_code') || '';
        const isUnlocked = sessionStorage.getItem('dompetku_pin_unlocked') === '1';
        const overlay = document.getElementById('dompetkuPinOverlay');
        if (overlay && savedPin && !isUnlocked) {
            overlay.style.display = 'flex';
        }
    }

    function verifyPinUnlock(inputId, errorId) {
        const savedPin = localStorage.getItem('dompetku_pin_code') || '';
        const inp = document.getElementById(inputId);
        const err = document.getElementById(errorId);
        const overlay = document.getElementById('dompetkuPinOverlay');
        if (!inp || !overlay) return;

        if ((inp.value || '').trim() === savedPin) {
            sessionStorage.setItem('dompetku_pin_unlocked', '1');
            overlay.style.display = 'none';
            inp.value = '';
            if (err) err.textContent = '';
        } else {
            if (err) err.textContent = 'PIN salah. Coba lagi.';
            inp.value = '';
            inp.focus();
        }
    }

    function savePinSetting(pinInputId, statusId) {
        const inp = document.getElementById(pinInputId);
        const st = document.getElementById(statusId);
        if (!inp) return;
        const val = (inp.value || '').trim();
        if (!/^\d{4}$/.test(val)) {
            if (st) st.textContent = 'PIN harus tepat 4 digit angka.';
            return;
        }
        localStorage.setItem('dompetku_pin_code', val);
        sessionStorage.setItem('dompetku_pin_unlocked', '1');
        if (st) st.textContent = 'PIN 4-digit aktif! Aplikasi akan terkunci saat sesi baru dibuka.';
        inp.value = '';
    }

    function disablePinSetting(statusId) {
        localStorage.removeItem('dompetku_pin_code');
        sessionStorage.removeItem('dompetku_pin_unlocked');
        const st = document.getElementById(statusId);
        if (st) st.textContent = 'Kunci PIN dinonaktifkan.';
    }

    function downloadRecapPng(data) {
        const d = data || {};
        const canvas = document.createElement('canvas');
        canvas.width = 760;
        canvas.height = 440;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const grad = ctx.createLinearGradient(0, 0, 760, 440);
        grad.addColorStop(0, '#0f172a');
        grad.addColorStop(1, '#1e293b');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 760, 440);

        ctx.strokeStyle = 'rgba(255,255,255,0.12)';
        ctx.lineWidth = 2;
        ctx.strokeRect(20, 20, 720, 400);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '600 16px system-ui, -apple-system, sans-serif';
        ctx.fillText('DOMPETKU PRO • KILAS BALIK BULAN INI', 48, 66);

        ctx.fillStyle = '#ffffff';
        ctx.font = '700 30px system-ui, -apple-system, sans-serif';
        ctx.fillText((d.bulan || 'Bulan Ini') + ' — ' + (d.nama || 'Mahasiswa'), 48, 108);

        const drawBox = (x, y, w, h, label, value, color) => {
            ctx.fillStyle = 'rgba(255,255,255,0.06)';
            ctx.fillRect(x, y, w, h);
            ctx.strokeStyle = 'rgba(255,255,255,0.1)';
            ctx.lineWidth = 1;
            ctx.strokeRect(x, y, w, h);
            ctx.fillStyle = '#94a3b8';
            ctx.font = '600 14px system-ui, -apple-system, sans-serif';
            ctx.fillText(label, x + 20, y + 34);
            ctx.fillStyle = color || '#ffffff';
            ctx.font = '700 22px system-ui, -apple-system, sans-serif';
            ctx.fillText(value, x + 20, y + 72);
        };

        drawBox(48, 145, 320, 100, 'PEMASUKAN BULAN INI', d.masuk || 'Rp 0', '#30d158');
        drawBox(392, 145, 320, 100, 'PENGELUARAN BULAN INI', d.keluar || 'Rp 0', '#ff453a');
        drawBox(48, 265, 320, 100, 'RASIO TABUNGAN', (d.rasio ?? 0) + '%', '#38bdf8');
        drawBox(392, 265, 320, 100, 'POS TERBESAR', String(d.topKat || '-').slice(0, 22), '#facc15');

        ctx.fillStyle = '#cbd5e1';
        ctx.font = '500 14px system-ui, -apple-system, sans-serif';
        ctx.fillText('Streak Catat Harian: ' + (d.streak || 0) + ' hari berturut-turut', 48, 398);

        const link = document.createElement('a');
        link.download = 'Kilas_Balik_DompetKu_' + (d.bulan || 'Bulan_Ini').replace(/\s+/g, '_') + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    }

    window.DompetKuSmart = {
        initAllRupiahPreviews,
        addSmartAmount,
        clearSmartAmount,
        applyQuickPreset,
        startVoiceTransaction,
        scanReceiptImage,
        registerDompetkuSW,
        formatRp,
        syncCategoryChips,
        pickCategoryChip,
        applySplitBill,
        verifyPinUnlock,
        savePinSetting,
        disablePinSetting,
        downloadRecapPng
    };

    function initAutoCategory() {
        const judulEl = document.getElementById('inputJudul');
        const selectEl = document.getElementById('selectKategori');
        if (!judulEl || !selectEl) return;

        const rules = [
            { kw: ['gojek', 'grab', 'bensin', 'pertamax', 'parkir', 'ojek', 'bus', 'kereta'], kat: 'transport' },
            { kw: ['makan', 'kopi', 'nasi', 'mie', 'ayam', 'bakso', 'minum', 'kafe', 'sarapan'], kat: 'makan' },
            { kw: ['kos', 'listrik', 'token', 'wifi', 'internet', 'kontrakan', 'air'], kat: 'kos' },
            { kw: ['buku', 'print', 'fotokopi', 'kuliah', 'alat tulis', 'pulpen'], kat: 'buku' },
            { kw: ['belanja', 'sabun', 'shampoo', 'indomaret', 'alfamart'], kat: 'belanja' },
            { kw: ['gaji', 'freelance', 'proyek', 'honor', 'upah'], kat: 'freelance' },
            { kw: ['ortu', 'kiriman', 'mama', 'papa', 'ayah', 'ibu'], kat: 'kiriman' },
            { kw: ['beasiswa', 'kip'], kat: 'beasiswa' }
        ];

        judulEl.addEventListener('input', () => {
            const val = judulEl.value.toLowerCase();
            if (!val || selectEl.getAttribute('data-manual-pick') === '1') return;
            for (const r of rules) {
                if (r.kw.some(k => val.includes(k))) {
                    const opt = Array.from(selectEl.options).find(o => o.text.toLowerCase().includes(r.kat));
                    if (opt && selectEl.value !== opt.value) {
                        selectEl.value = opt.value;
                        syncCategoryChips('selectKategori', 'kategoriChipPicker');
                    }
                    break;
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initAllRupiahPreviews();
        initCategoryChips();
        initAutoCategory();
        initPinLock();
    });
})(window, document);

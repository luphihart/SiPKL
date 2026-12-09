/**
 * HD Canvas renderer untuk Kartu Peserta PKL 2 Halaman (Depan & Belakang)
 * Mendukung ekspor PNG & JPG resolusi tinggi (1000x1500 per sisi, 2160x1620 gabung).
 */

const CARD_W = 1000;
const CARD_H = 1500;
const FONT_FAMILY = '"Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, sans-serif';

function loadImage(url) {
    if (!url) return Promise.resolve(null);
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = url;
    });
}

function roundRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
}

function wrapText(ctx, text, maxWidth) {
    const clean = String(text || '').trim();
    if (!clean) return [];
    const words = clean.split(/\s+/);
    const lines = [];
    let current = '';

    for (const word of words) {
        const test = current ? `${current} ${word}` : word;
        if (ctx.measureText(test).width <= maxWidth) {
            current = test;
        } else {
            if (current) lines.push(current);
            // Handle single extra-long word
            if (ctx.measureText(word).width > maxWidth) {
                let chunk = '';
                for (const ch of word) {
                    if (ctx.measureText(chunk + ch).width > maxWidth && chunk) {
                        lines.push(chunk);
                        chunk = ch;
                    } else {
                        chunk += ch;
                    }
                }
                current = chunk;
            } else {
                current = word;
            }
        }
    }
    if (current) lines.push(current);
    return lines;
}

function drawCenteredLines(ctx, lines, cx, startY, lineHeight) {
    let y = startY;
    for (const line of lines) {
        ctx.fillText(line, cx, y);
        y += lineHeight;
    }
    return y;
}

function drawHeaderWave(ctx, headerColor, accentColor, height) {
    const grad = ctx.createLinearGradient(0, 0, CARD_W, height);
    grad.addColorStop(0, headerColor);
    grad.addColorStop(1, accentColor);

    ctx.save();
    ctx.beginPath();
    ctx.moveTo(0, 0);
    ctx.lineTo(CARD_W, 0);
    ctx.lineTo(CARD_W, height - 60);
    ctx.quadraticCurveTo(CARD_W * 0.5, height + 50, 0, height - 60);
    ctx.closePath();
    ctx.fillStyle = grad;
    ctx.fill();

    // Subtle decorative light circles inside header
    ctx.clip();
    ctx.fillStyle = 'rgba(255, 255, 255, 0.08)';
    ctx.beginPath();
    ctx.arc(CARD_W * 0.12, height * 0.2, 160, 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.arc(CARD_W * 0.9, height * 0.72, 210, 0, Math.PI * 2);
    ctx.fill();

    // Subtle dot accents
    ctx.fillStyle = 'rgba(255, 255, 255, 0.12)';
    for (let r = 0; r < 4; r++) {
        for (let c = 0; c < 6; c++) {
            ctx.beginPath();
            ctx.arc(70 + c * 28, 70 + r * 28, 3.5, 0, Math.PI * 2);
            ctx.fill();
        }
    }
    ctx.restore();

    // Accent curved ribbon directly under wave
    ctx.save();
    ctx.beginPath();
    ctx.moveTo(0, height - 54);
    ctx.quadraticCurveTo(CARD_W * 0.5, height + 56, CARD_W, height - 54);
    ctx.lineWidth = 10;
    ctx.strokeStyle = accentColor;
    ctx.globalAlpha = 0.35;
    ctx.stroke();
    ctx.restore();
}

function drawFooterBar(ctx, headerColor, accentColor, footerText = '') {
    const cleanFooter = String(footerText || '').trim();
    if (!cleanFooter) {
        // Thin accent stripe
        ctx.fillStyle = accentColor;
        ctx.fillRect(0, CARD_H - 54, CARD_W, 12);

        // Primary base stripe
        const grad = ctx.createLinearGradient(0, CARD_H - 42, CARD_W, CARD_H);
        grad.addColorStop(0, headerColor);
        grad.addColorStop(1, accentColor);
        ctx.fillStyle = grad;
        ctx.fillRect(0, CARD_H - 42, CARD_W, 42);
        return;
    }

    ctx.save();
    ctx.font = `600 24px ${FONT_FAMILY}`;
    const lines = wrapText(ctx, cleanFooter, CARD_W - 110).slice(0, 3);
    const lineH = 32;
    const footerH = Math.max(108, lines.length * lineH + 44);

    // Thin accent stripe above footer
    ctx.fillStyle = accentColor;
    ctx.fillRect(0, CARD_H - footerH - 10, CARD_W, 10);

    // Gradient footer background
    const grad = ctx.createLinearGradient(0, CARD_H - footerH, CARD_W, CARD_H);
    grad.addColorStop(0, headerColor);
    grad.addColorStop(1, accentColor);
    ctx.fillStyle = grad;
    ctx.fillRect(0, CARD_H - footerH, CARD_W, footerH);

    // Centered white footer text
    ctx.fillStyle = '#ffffff';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    const startY = CARD_H - footerH + (footerH - (lines.length - 1) * lineH) / 2;
    drawCenteredLines(ctx, lines, CARD_W / 2, startY, lineH);
    ctx.restore();
}

function drawCoverImage(ctx, img, x, y, w, h) {
    const srcRatio = img.width / img.height;
    const dstRatio = w / h;
    let sx = 0;
    let sy = 0;
    let sw = img.width;
    let sh = img.height;

    if (srcRatio > dstRatio) {
        sw = img.height * dstRatio;
        sx = (img.width - sw) / 2;
    } else {
        sh = img.width / dstRatio;
        sy = (img.height - sh) * 0.25;
    }

    ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
}

function drawFrontCard(ctx, data, logoImg, avatarImg) {
    const headerColor = data.cardHeaderColor || '#1d4ed8';
    const accentColor = data.cardAccentColor || '#0284c7';
    const cx = CARD_W / 2;

    // Clean card background
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, CARD_W, CARD_H);

    // Soft subtle watermark glow at bottom
    ctx.save();
    ctx.fillStyle = headerColor;
    ctx.globalAlpha = 0.035;
    ctx.beginPath();
    ctx.arc(CARD_W * 0.92, CARD_H * 0.86, 280, 0, Math.PI * 2);
    ctx.fill();
    ctx.beginPath();
    ctx.arc(CARD_W * 0.08, CARD_H * 0.72, 200, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    // Header wave
    drawHeaderWave(ctx, headerColor, accentColor, 445);

    // Logo + Title + School Name (centered)
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    let cursorY = 62;
    if (logoImg) {
        const badgeSize = 104;
        ctx.save();
        roundRectPath(ctx, cx - badgeSize / 2, cursorY, badgeSize, badgeSize, 24);
        ctx.fillStyle = 'rgba(255,255,255,0.96)';
        ctx.shadowColor = 'rgba(15, 23, 42, 0.2)';
        ctx.shadowBlur = 18;
        ctx.shadowOffsetY = 6;
        ctx.fill();
        ctx.restore();

        const pad = 13;
        const inner = badgeSize - pad * 2;
        const ratio = Math.min(inner / logoImg.width, inner / logoImg.height);
        const lw = logoImg.width * ratio;
        const lh = logoImg.height * ratio;
        ctx.drawImage(logoImg, cx - lw / 2, cursorY + (badgeSize - lh) / 2, lw, lh);
        cursorY += badgeSize + 34;
    } else {
        cursorY = 114;
    }

    // KARTU PESERTA PKL pill
    ctx.font = `800 31px ${FONT_FAMILY}`;
    ctx.fillStyle = 'rgba(255,255,255,0.95)';
    ctx.fillText('KARTU PESERTA PKL', cx, cursorY);

    // NAMA SEKOLAH
    cursorY += 50;
    ctx.font = `800 40px ${FONT_FAMILY}`;
    ctx.fillStyle = '#ffffff';
    const schoolLines = wrapText(ctx, (data.schoolName || '').toUpperCase(), CARD_W - 120).slice(0, 2);
    drawCenteredLines(ctx, schoolLines, cx, cursorY, 48);

    // Portrait Photo Frame overlapping wave
    const photoW = 330;
    const photoH = 405;
    const photoX = cx - photoW / 2;
    const photoY = 372;

    ctx.save();
    roundRectPath(ctx, photoX - 12, photoY - 12, photoW + 24, photoH + 24, 44);
    ctx.fillStyle = '#ffffff';
    ctx.shadowColor = 'rgba(15, 23, 42, 0.18)';
    ctx.shadowBlur = 32;
    ctx.shadowOffsetY = 14;
    ctx.fill();
    ctx.restore();

    // Accent ring around photo
    ctx.save();
    roundRectPath(ctx, photoX - 5, photoY - 5, photoW + 10, photoH + 10, 38);
    ctx.strokeStyle = accentColor;
    ctx.globalAlpha = 0.45;
    ctx.lineWidth = 4;
    ctx.stroke();
    ctx.restore();

    // Photo content
    ctx.save();
    roundRectPath(ctx, photoX, photoY, photoW, photoH, 34);
    ctx.clip();
    if (avatarImg) {
        drawCoverImage(ctx, avatarImg, photoX, photoY, photoW, photoH);
    } else {
        ctx.fillStyle = '#f1f5f9';
        ctx.fillRect(photoX, photoY, photoW, photoH);
        ctx.fillStyle = '#64748b';
        ctx.font = `800 128px ${FONT_FAMILY}`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(data.initials || 'PKL', cx, photoY + photoH / 2);
    }
    ctx.restore();

    // Student Name
    let textY = photoY + photoH + 66;
    ctx.fillStyle = '#0f172a';
    ctx.font = `800 46px ${FONT_FAMILY}`;
    const nameLines = wrapText(ctx, (data.studentName || '').toUpperCase(), CARD_W - 120).slice(0, 2);
    textY = drawCenteredLines(ctx, nameLines, cx, textY, 54);

    // NIS Pill
    const nisText = `NIS. ${data.nis || '-'}`;
    ctx.font = `700 31px ${FONT_FAMILY}`;
    const nisW = Math.max(290, ctx.measureText(nisText).width + 84);
    const nisH = 60;
    const nisY = textY + 10;

    ctx.save();
    roundRectPath(ctx, cx - nisW / 2, nisY, nisW, nisH, 30);
    ctx.fillStyle = headerColor;
    ctx.fill();
    ctx.restore();

    ctx.fillStyle = '#ffffff';
    ctx.fillText(nisText, cx, nisY + nisH / 2 + 1);

    // Subtle divider
    const divY = nisY + nisH + 40;
    ctx.fillStyle = '#e2e8f0';
    ctx.fillRect(cx - 180, divY, 360, 3);
    ctx.fillStyle = accentColor;
    ctx.fillRect(cx - 48, divY - 1, 96, 5);

    // KELAS
    const classY = divY + 52;
    ctx.fillStyle = '#0f172a';
    ctx.font = `800 40px ${FONT_FAMILY}`;
    ctx.fillText((data.className || '-').toUpperCase(), cx, classY);

    // NAMA JURUSAN
    const majorY = classY + 50;
    ctx.fillStyle = '#475569';
    ctx.font = `600 32px ${FONT_FAMILY}`;
    const majorLines = wrapText(ctx, data.majorName || '-', CARD_W - 140).slice(0, 2);
    drawCenteredLines(ctx, majorLines, cx, majorY, 42);

    // Footer bar dengan teks footer kartu siswa
    drawFooterBar(ctx, headerColor, accentColor, data.cardFooterText || '');
}

function drawBackCard(ctx, data, logoImg) {
    const headerColor = data.cardHeaderColor || '#1d4ed8';
    const accentColor = data.cardAccentColor || '#0284c7';
    const cx = CARD_W / 2;

    // Clean background
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, CARD_W, CARD_H);

    // Subtle corner glow
    ctx.save();
    ctx.fillStyle = headerColor;
    ctx.globalAlpha = 0.035;
    ctx.beginPath();
    ctx.arc(CARD_W * 0.1, CARD_H * 0.85, 260, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();

    // Header wave
    drawHeaderWave(ctx, headerColor, accentColor, 265);

    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    // Header title
    ctx.font = `800 42px ${FONT_FAMILY}`;
    ctx.fillStyle = '#ffffff';
    ctx.fillText('KARTU PESERTA PKL', cx, 118);

    ctx.font = `600 24px ${FONT_FAMILY}`;
    ctx.fillStyle = 'rgba(255,255,255,0.88)';
    ctx.fillText((data.schoolName || '').toUpperCase(), cx, 174);

    // Statement Box
    const stmtBoxX = 76;
    const stmtBoxW = CARD_W - 152;
    const stmtBoxY = 325;
    const statementText = `NAMA YANG BERSANGKUTAN PADA KARTU INI ADALAH SISWA PRAKTIK KERJA LAPANGAN (PKL) DARI ${(data.schoolName || '-').toUpperCase()} JURUSAN ${(data.majorName || '-').toUpperCase()}`;

    ctx.font = `700 28px ${FONT_FAMILY}`;
    const stmtLines = wrapText(ctx, statementText, stmtBoxW - 76);
    const stmtLineH = 44;
    const stmtBoxH = Math.max(220, stmtLines.length * stmtLineH + 76);

    ctx.save();
    roundRectPath(ctx, stmtBoxX, stmtBoxY, stmtBoxW, stmtBoxH, 30);
    ctx.fillStyle = '#f8fafc';
    ctx.fill();
    ctx.lineWidth = 2.5;
    ctx.strokeStyle = '#e2e8f0';
    ctx.stroke();
    ctx.restore();

    ctx.fillStyle = '#1e293b';
    const stmtStartY = stmtBoxY + (stmtBoxH - (stmtLines.length - 1) * stmtLineH) / 2;
    drawCenteredLines(ctx, stmtLines, cx, stmtStartY, stmtLineH);

    // Validity Box ("KARTU INI BERLAKU MULAI" + Periode PKL)
    const valBoxY = stmtBoxY + stmtBoxH + 46;
    const valBoxH = 176;

    ctx.save();
    roundRectPath(ctx, stmtBoxX, valBoxY, stmtBoxW, valBoxH, 28);
    ctx.fillStyle = headerColor;
    ctx.globalAlpha = 0.07;
    ctx.fill();
    ctx.globalAlpha = 0.25;
    ctx.lineWidth = 2.5;
    ctx.strokeStyle = headerColor;
    ctx.stroke();
    ctx.restore();

    ctx.fillStyle = headerColor;
    ctx.font = `800 26px ${FONT_FAMILY}`;
    ctx.fillText('KARTU INI BERLAKU MULAI', cx, valBoxY + 54);

    ctx.fillStyle = '#0f172a';
    ctx.font = `800 32px ${FONT_FAMILY}`;
    const periodLines = wrapText(ctx, data.periodText || '-', stmtBoxW - 60).slice(0, 2);
    const periodStartY = periodLines.length > 1 ? valBoxY + 104 : valBoxY + 118;
    drawCenteredLines(ctx, periodLines, cx, periodStartY, 40);

    // Divider before CONTACT
    const divY = valBoxY + valBoxH + 58;
    ctx.fillStyle = '#e2e8f0';
    ctx.fillRect(cx - 220, divY, 440, 2.5);
    ctx.fillStyle = accentColor;
    ctx.fillRect(cx - 56, divY - 1, 112, 4.5);

    // CONTACT Section
    let cy = divY + 58;
    ctx.fillStyle = headerColor;
    ctx.font = `800 30px ${FONT_FAMILY}`;
    ctx.fillText('CONTACT', cx, cy);

    cy += 56;
    ctx.fillStyle = '#0f172a';
    ctx.font = `800 34px ${FONT_FAMILY}`;
    const contactSchoolLines = wrapText(ctx, data.schoolName || '-', CARD_W - 140).slice(0, 2);
    cy = drawCenteredLines(ctx, contactSchoolLines, cx, cy, 44);

    cy += 14;
    ctx.fillStyle = '#475569';
    ctx.font = `500 27px ${FONT_FAMILY}`;
    const addrLines = wrapText(ctx, data.schoolAddress || '-', CARD_W - 160).slice(0, 3);
    cy = drawCenteredLines(ctx, addrLines, cx, cy, 38);

    if (data.schoolPhone) {
        cy += 16;
        ctx.fillStyle = '#334155';
        ctx.font = `700 28px ${FONT_FAMILY}`;
        ctx.fillText(`Telp. ${data.schoolPhone}`, cx, cy);
        cy += 42;
    }

    if (data.schoolWebsite) {
        cy += 4;
        ctx.fillStyle = headerColor;
        ctx.font = `700 28px ${FONT_FAMILY}`;
        ctx.fillText(data.schoolWebsite, cx, cy);
    }

    // Subtle school logo watermark at bottom right if exists
    if (logoImg) {
        ctx.save();
        ctx.globalAlpha = 0.06;
        const wmSize = 180;
        const ratio = Math.min(wmSize / logoImg.width, wmSize / logoImg.height);
        const lw = logoImg.width * ratio;
        const lh = logoImg.height * ratio;
        ctx.drawImage(logoImg, CARD_W - lw - 48, CARD_H - lh - 86, lw, lh);
        ctx.restore();
    }

    // Footer bar
    drawFooterBar(ctx, headerColor, accentColor);
}

export async function exportStudentCard(data, side = 'both', format = 'png') {
    if (document.fonts && document.fonts.ready) {
        await document.fonts.ready;
    }

    const [logoImg, avatarImg] = await Promise.all([
        loadImage(data.schoolLogoUrl),
        loadImage(data.avatarUrl),
    ]);

    const mime = format === 'jpg' ? 'image/jpeg' : 'image/png';
    const ext = format === 'jpg' ? 'jpg' : 'png';
    const quality = format === 'jpg' ? 0.95 : undefined;
    const safeNis = data.safeNis || 'siswa';

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    if (side === 'front' || side === 'back') {
        canvas.width = CARD_W;
        canvas.height = CARD_H;

        if (side === 'front') {
            drawFrontCard(ctx, data, logoImg, avatarImg);
        } else {
            drawBackCard(ctx, data, logoImg);
        }
    } else {
        // Both sides side-by-side on clean studio canvas
        const pad = 60;
        const gap = 60;
        canvas.width = CARD_W * 2 + pad * 2 + gap;
        canvas.height = CARD_H + pad * 2;

        ctx.fillStyle = '#f1f5f9';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        const frontCanvas = document.createElement('canvas');
        frontCanvas.width = CARD_W;
        frontCanvas.height = CARD_H;
        drawFrontCard(frontCanvas.getContext('2d'), data, logoImg, avatarImg);

        const backCanvas = document.createElement('canvas');
        backCanvas.width = CARD_W;
        backCanvas.height = CARD_H;
        drawBackCard(backCanvas.getContext('2d'), data, logoImg);

        // Draw front card with soft shadow & rounded corners
        ctx.save();
        ctx.shadowColor = 'rgba(15, 23, 42, 0.14)';
        ctx.shadowBlur = 36;
        ctx.shadowOffsetY = 14;
        roundRectPath(ctx, pad, pad, CARD_W, CARD_H, 42);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.restore();

        ctx.save();
        roundRectPath(ctx, pad, pad, CARD_W, CARD_H, 42);
        ctx.clip();
        ctx.drawImage(frontCanvas, pad, pad);
        ctx.restore();

        // Draw back card with soft shadow & rounded corners
        const backX = pad + CARD_W + gap;
        ctx.save();
        ctx.shadowColor = 'rgba(15, 23, 42, 0.14)';
        ctx.shadowBlur = 36;
        ctx.shadowOffsetY = 14;
        roundRectPath(ctx, backX, pad, CARD_W, CARD_H, 42);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.restore();

        ctx.save();
        roundRectPath(ctx, backX, pad, CARD_W, CARD_H, 42);
        ctx.clip();
        ctx.drawImage(backCanvas, backX, pad);
        ctx.restore();
    }

    const suffix = side === 'front' ? 'halaman-1' : (side === 'back' ? 'halaman-2' : 'depan-belakang');
    const filename = `kartu-peserta-pkl-${safeNis}-${suffix}.${ext}`;

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, mime, quality));
    if (!blob) {
        throw new Error('Gagal merender gambar kartu.');
    }

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 4000);
}

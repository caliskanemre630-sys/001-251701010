<?php

// Öğrenci No: 251701010 (Oyun No: 701010)

declare(strict_types=1);

function adim(array $s, string $a): array {
    if ($s['bitti']) {
        return $s;
    }

    if ($a === 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }

        $s['musteri_sira']++;
        $s['gunluk_musteri']++;

        $musteriBilgi = musteri((int)$s['no'], (int)$s['musteri_sira']);
        $urunKodu = $musteriBilgi['urun'];
        $urunAdi = $s['urunler'][$urunKodu]['ad'];

        $istenenAdet = $s['yogunluk'] ? 2 : 1;
        $s['yogunluk'] = false;

        if ($s['elektrik'] > 0) {
            $s['elektrik']--;
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 8);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "👤 {$musteriBilgi['ad']} ({$musteriBilgi['tip']}, bütçe {$musteriBilgi['butce']} TL) {$urunAdi} istiyor → Satış yok";
        } elseif ($s['urunler'][$urunKodu]['stok'] <= 0) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "👤 {$musteriBilgi['ad']} ({$musteriBilgi['tip']}, bütçe {$musteriBilgi['butce']} TL) {$urunAdi} istiyor → Satış yok";
        } else {
            $satisAdet = min($istenenAdet, $s['urunler'][$urunKodu]['stok']);
            $toplamTutar = $s['urunler'][$urunKodu]['fiyat'] * $satisAdet;

            if ($musteriBilgi['tip'] === 'Öğrenci' || $musteriBilgi['tip'] === 'Burslu Öğrenci') {
                $toplamTutar = intdiv($toplamTutar * 90, 100);
            }

            if ($musteriBilgi['butce'] < $toplamTutar) {
                $s['memnuniyet'] = max(0, $s['memnuniyet'] - 2);
                $s['seri'] = 0;
                $s['gunluk_ret']++;
                $s['ret_sayac'][$urunKodu]++;

                if ($s['ret_sayac'][$urunKodu] >= 2) {
                    $s['urunler'][$urunKodu]['fiyat'] -= intdiv($s['urunler'][$urunKodu]['fiyat'], 10);
                    $s['ret_sayac'][$urunKodu] = 0;
                }

                $s['log'][] = "👤 {$musteriBilgi['ad']} ({$musteriBilgi['tip']}, bütçe {$musteriBilgi['butce']} TL) {$urunAdi} istiyor → Satış yok";
            } else {
                $s['urunler'][$urunKodu]['stok'] -= $satisAdet;
                $s['kasa'] += $toplamTutar;
                $s['memnuniyet'] = min(100, $s['memnuniyet'] + 1);
                $s['seri']++;

                if ($s['seri'] >= 3) {
                    $s['kasa'] += 10;
                    $s['seri'] = 0;
                }

                if ($s['urunler'][$urunKodu]['stok'] <= 3 && !$s['zam'][$urunKodu]) {
                    $s['urunler'][$urunKodu]['fiyat'] += 5;
                    $s['zam'][$urunKodu] = true;
                }

                $s['log'][] = "👤 {$musteriBilgi['ad']} ({$musteriBilgi['tip']}, bütçe {$musteriBilgi['butce']} TL) {$urunAdi} istiyor → Satış: {$satisAdet} adet";
            }
        }

        $gelenOlay = olay((int)$s['no'], (int)$s['musteri_sira']);
        if ($gelenOlay === 'elektrik') {
            $s['elektrik'] = 1;
            $s['log'][] = '⚡ Elektrik kesintisi';
        } elseif ($gelenOlay === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = '👥 Öğle yoğunluğu';
        } elseif ($gelenOlay === 'tedarik') {
            $maxUrun = null;
            $maxStok = -1;
            foreach ($s['urunler'] as $kod => $detay) {
                if ($detay['stok'] > $maxStok) {
                    $maxStok = $detay['stok'];
                    $maxUrun = $kod;
                }
            }
            if ($maxUrun !== null) {
                $s['urunler'][$maxUrun]['stok'] = max(0, $s['urunler'][$maxUrun]['stok'] - 2);
            }
            $s['log'][] = '📦 Tedarik sorunu';
        } elseif ($gelenOlay === 'bahsis') {
            $s['kasa'] += ($s['memnuniyet'] >= 80) ? 20 : 5;
            $s['log'][] = '😊 Memnun müşteri';
        }

        if ($s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        }

        return $s;
    }

    if ($a === 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }

        $bitenGun = $s['gun'];
        $s['kasa'] -= 50 + 10 * $s['gun'];

        if ($s['gunluk_ret'] === 0) {
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
        } elseif ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
        }

        $s['urunler']['tost']['stok'] -= intdiv($s['urunler']['tost']['stok'], 2);
        $s['urunler']['hamburger']['stok'] -= intdiv($s['urunler']['hamburger']['stok'], 2);

        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['seri'] = 0;
        $s['elektrik'] = 0;
        $s['yogunluk'] = false;
        $s['log'][] = "🌙 Gün {$bitenGun} kapandı";

        if ($s['kasa'] < 0 || $s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        } elseif ($s['gun'] >= 5) {
            $s['bitti'] = true;
            $s['kazandi'] = ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 60);
        } else {
            $s['gun']++;
        }

        return $s;
    }

    if (preg_match('/^T-([a-z]+)-(\d+)$/', $a, $parca) === 1) {
        $urunKodu = $parca[1];
        $miktar = (int)$parca[2];

        if (!isset($s['urunler'][$urunKodu]) || $miktar <= 0) {
            return $s;
        }

        $birimFiyat = $s['urunler'][$urunKodu]['fiyat'] * 2;
        if ($miktar >= 5) {
            $birimFiyat = intdiv($birimFiyat * 80, 100);
        }

        $alinanMiktar = $birimFiyat > 0 ? min($miktar, max(0, intdiv($s['kasa'], $birimFiyat))) : 0;
        $s['urunler'][$urunKodu]['stok'] += $alinanMiktar;
        $s['kasa'] -= $alinanMiktar * $birimFiyat;
        $s['log'][] = "🚚 {$s['urunler'][$urunKodu]['ad']} tedarik: {$alinanMiktar} adet";

        return $s;
    }

    return $s;
}
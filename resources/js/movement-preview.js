// Samakan format jumlah dengan validasi integer pada MovementRequest.
export function movementPreview({ value, stock, minimum, outgoing, max, unit }) {
    if (value === '') return { balance: null, warning: '' };

    const quantity = Number(value);
    if (!/^[1-9][0-9]*$/.test(value) || !Number.isSafeInteger(quantity) || quantity > max) {
        return { balance: null, warning: 'Masukkan jumlah bulat antara 1 dan ' + max + '.' };
    }

    const balance = stock + (outgoing ? -quantity : quantity);
    if (balance < 0) {
        return { balance: null, warning: 'Jumlah keluar melebihi stok yang tersedia.' };
    }
    if (balance > max) {
        return { balance: null, warning: 'Stok akhir melebihi batas ' + max + ' ' + unit + '.' };
    }

    // Urutan mengikuti Product::getStatusAttribute, termasuk saat stok tepat di batas.
    const status = balance === 0 ? 'Habis' : balance <= minimum ? 'Menipis' : 'Aman';

    return { balance, status, warning: '' };
}

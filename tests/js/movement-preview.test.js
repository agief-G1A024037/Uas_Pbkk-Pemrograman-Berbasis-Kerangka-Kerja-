import assert from 'node:assert/strict';
import test from 'node:test';
import { movementPreview } from '../../resources/js/movement-preview.js';

const coffee = { stock: 8, minimum: 5, outgoing: true, max: 1_000_000_000, unit: 'bungkus' };
const preview = (value, changes = {}) => movementPreview({ ...coffee, ...changes, value });

test('pengeluaran empat bungkus membuat kopi menipis', () => {
    assert.deepEqual(preview('4'), { balance: 4, status: 'Menipis', warning: '' });
});

test('stok tepat pada batas minimum masih menipis', () => {
    assert.equal(preview('3').status, 'Menipis');
    assert.equal(preview('2').status, 'Aman');
});

test('pengeluaran seluruh stok sah dan menghasilkan status habis', () => {
    assert.deepEqual(preview('8'), { balance: 0, status: 'Habis', warning: '' });
});

test('penerimaan sebagian dan penuh menghasilkan status yang sesuai', () => {
    const incoming = { stock: 4, outgoing: false };
    assert.equal(preview('1', incoming).status, 'Menipis');
    assert.deepEqual(preview('7', incoming), { balance: 11, status: 'Aman', warning: '' });
});

test('kolom kosong belum menghasilkan saldo, status, atau peringatan', () => {
    assert.deepEqual(preview(''), { balance: null, warning: '' });
});

test('jumlah harus bilangan bulat positif sesuai format server', () => {
    for (const value of ['0', '-2', '1.5', '2.0', '1e2', '04', '1000000001']) {
        const result = preview(value);
        assert.equal(result.balance, null, value);
        assert.equal(result.status, undefined, value);
        assert.match(result.warning, /jumlah bulat/, value);
    }
});

test('pengeluaran melebihi stok tidak menampilkan saldo negatif', () => {
    const result = preview('9');
    assert.equal(result.balance, null);
    assert.match(result.warning, /melebihi stok/);
});

test('saldo boleh mencapai batas maksimum tetapi tidak boleh melampauinya', () => {
    const incoming = { stock: coffee.max - 1, outgoing: false };
    assert.equal(preview('1', incoming).balance, coffee.max);
    const result = preview('2', incoming);
    assert.equal(result.balance, null);
    assert.match(result.warning, /1000000000 bungkus/);
});

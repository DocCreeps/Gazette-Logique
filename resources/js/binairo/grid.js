export const emptyCell = -1;
export const digitKeys = '01';

export function parse(gridStr, size) {
    const total = size * size;
    const clean = (gridStr || '').padEnd(total, '.').slice(0, total);
    return Array.from(clean, (ch) => {
        if (ch === '0') return 0;
        if (ch === '1') return 1;
        return -1;
    });
}

export function serialize(cells) {
    return cells.map((v) => (v === 0 ? '0' : v === 1 ? '1' : '.')).join('');
}

export function conflicts(cells, size) {
    const conflictSet = new Set();
    const half = size / 2;
    const completedRows = new Map();
    const completedCols = new Map();

    const checkLine = (indices, completedMap) => {
        const zeros = [];
        const ones = [];
        let signature = '';
        let full = true;

        for (let i = 0; i < size; i++) {
            const idx = indices[i];
            const val = cells[idx];

            if (val === 0) {
                zeros.push(idx);
                signature += '0';
            } else if (val === 1) {
                ones.push(idx);
                signature += '1';
            } else {
                full = false;
            }

            if (i >= 2 && val !== -1 && val === cells[indices[i - 1]] && val === cells[indices[i - 2]]) {
                conflictSet.add(indices[i - 2]);
                conflictSet.add(indices[i - 1]);
                conflictSet.add(idx);
            }
        }

        if (zeros.length > half) zeros.forEach((idx) => conflictSet.add(idx));
        if (ones.length > half) ones.forEach((idx) => conflictSet.add(idx));

        if (full) {
            if (completedMap.has(signature)) {
                completedMap.get(signature).forEach((idx) => conflictSet.add(idx));
                indices.forEach((idx) => conflictSet.add(idx));
            } else {
                completedMap.set(signature, indices);
            }
        }
    };

    for (let line = 0; line < size; line++) {
        const rowIndices = [];
        const colIndices = [];
        for (let offset = 0; offset < size; offset++) {
            rowIndices.push(line * size + offset);
            colIndices.push(offset * size + line);
        }
        checkLine(rowIndices, completedRows);
        checkLine(colIndices, completedCols);
    }

    return conflictSet;
}

export function arePeers(first, second, size) {
    if (first === null || first === second) return false;
    const r1 = Math.floor(first / size);
    const c1 = first % size;
    const r2 = Math.floor(second / size);
    const c2 = second % size;
    return r1 === r2 || c1 === c2;
}
